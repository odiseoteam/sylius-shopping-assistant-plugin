<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Controller;

use Odiseo\AiConversationalAgentBundle\Execution\HostToolInvoker;
use Odiseo\AiConversationalAgentBundle\Fencing\Sanitizer;
use Odiseo\AiConversationalAgentBundle\Gate\ProvenanceGate;
use Odiseo\AiConversationalAgentBundle\Session\SessionResolver;
use Odiseo\AiConversationalAgentBundle\Streaming\EventType;
use Odiseo\AiConversationalAgentBundle\Streaming\ToolOutcome;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CartCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\Provenance;
use Odiseo\SyliusShoppingAssistantPlugin\Port\CartOperator;
use Odiseo\SyliusShoppingAssistantPlugin\Port\Unavailable;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * El botón "Agregar" de una card: corre `add_to_cart` por el mismo executor que el modelo, así
 * proveniencia, opciones y topes valen igual, y le deja al modelo una nota para el turno
 * siguiente. El texto del resultado está escrito para el modelo; el botón recibe un motivo
 * corto en el idioma del cliente.
 */
final class CartController
{
    /** Goes into the prompt, not to the shopper: it stays in the prompt's own language. */
    private const NOTE = 'The customer pressed "Add" on %s (%s), quantity %d.';

    private const HELD = [
        ProvenanceGate::NAME => 'not_in_conversation',
        CartCapability::OPTIONS_GATE => 'choose_options',
    ];

    public function __construct(
        private readonly SessionResolver $sessions,
        private readonly HostToolInvoker $invoker,
        private readonly CartOperator $cart,
        private readonly LoggerInterface $logger,
        private readonly RateLimiterFactoryInterface $limiter,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function add(Request $request): Response
    {
        $record = $this->sessions->resolve($request);

        if (!$this->limiter->create($record->sessionId)->consume()->isAccepted()) {
            return $this->refuse('too_many_cart_changes', 429);
        }

        $body = $request->toArray();
        $productId = trim((string) ($body['product_id'] ?? ''));
        $quantity = max(1, (int) ($body['quantity'] ?? 1));
        if ('' === $productId) {
            return $this->refuse('missing_product', 400);
        }

        // Igual que en el chat: el carrito se persiste antes de escribir, para que quede en la sesión.
        $this->cart->ensureCart();

        $product = Provenance::product($record->state, $productId);
        $note = null === $product
            ? null
            : \sprintf(self::NOTE, Sanitizer::label($product->title, 120), $productId, $quantity);

        try {
            $outcome = $this->invoker->invoke(
                CartCapability::ADD,
                ['product_id' => $productId, 'quantity' => $quantity],
                $record,
                $this->sessions->context($record, \is_array($body['page'] ?? null) ? $body['page'] : []),
                $note,
            );
        } catch (Unavailable $unavailable) {
            // El detalle está escrito para el modelo; queda en el log, el botón recibe el resumen.
            $this->logger->notice('the direct add was refused by the cart', ['reason' => $unavailable->getMessage()]);

            return $this->refuse('out_of_stock', 400);
        } catch (\Throwable $failed) {
            $this->logger->error('the direct add failed', ['exception' => $failed]);

            return $this->refuse('add_failed', 503);
        }

        if ($outcome->refused()) {
            return $this->refuse(self::HELD[$outcome->blocked ?? ''] ?? 'add_refused', 400);
        }

        return new JsonResponse(['ok' => true, 'cart' => $this->cartFrom($outcome)]);
    }

    /** El mismo par que las rutas del bundle: código para el widget, texto como respaldo. */
    private function refuse(string $code, int $status): JsonResponse
    {
        return new JsonResponse(['code' => $code, 'message' => $this->trans('error.http.'.$code)], $status);
    }

    /** @return array<string, mixed>|null */
    private function cartFrom(ToolOutcome $outcome): ?array
    {
        foreach ($outcome->events as $event) {
            if (EventType::StateUpdate === $event->type && 'cart' === ($event->data['key'] ?? null)) {
                return \is_array($event->data['value'] ?? null) ? $event->data['value'] : null;
            }
        }

        return null;
    }

    private function trans(string $key): string
    {
        return $this->translator->trans($key, [], 'OdiseoSyliusShoppingAssistant');
    }
}
