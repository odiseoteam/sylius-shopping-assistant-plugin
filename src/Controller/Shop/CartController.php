<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Controller\Shop;

use Odiseo\AiConversationalAgentBundle\Bridge\Symfony\Session\SessionResolver;
use Odiseo\AiConversationalAgentBundle\Execution\HostToolInvoker;
use Odiseo\AiConversationalAgentBundle\Fencing\Sanitizer;
use Odiseo\AiConversationalAgentBundle\Gate\ProvenanceGate;
use Odiseo\AiConversationalAgentBundle\Streaming\EventType;
use Odiseo\AiConversationalAgentBundle\Streaming\ToolOutcome;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CartCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Cart\CartOperatorInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Exception\UnavailableException;
use Odiseo\SyliusShoppingAssistantPlugin\Session\ShopProvenance;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The card's "Add" button. Runs `add_to_cart` through the model's executor, so provenance,
 * options and caps apply the same, and leaves the model a note for the next turn. The result
 * text is written for the model; the button gets a short reason in the customer's language.
 */
final class CartController
{
    /** Goes into the prompt, not to the shopper: it stays in the prompt's own language. */
    public const ADD_NOTE = 'The customer pressed "Add" on %s (%s), quantity %d.';

    private const HELD = [
        ProvenanceGate::NAME => 'not_in_conversation',
        CartCapability::OPTIONS_GATE => 'choose_options',
    ];

    public function __construct(
        private readonly SessionResolver $sessions,
        private readonly HostToolInvoker $invoker,
        private readonly CartOperatorInterface $cart,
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
        $productId = trim(Scalar::string($body['product_id'] ?? null));
        $quantity = max(1, Scalar::int($body['quantity'] ?? null, 1));
        if ('' === $productId) {
            return $this->refuse('missing_product', 400);
        }

        // As in the chat, save the cart before writing so it stays in the session.
        $this->cart->ensureCart();

        $product = ShopProvenance::product($record->state, $productId);
        $note = null === $product
            ? null
            : \sprintf(self::ADD_NOTE, Sanitizer::label($product->title, 120), $productId, $quantity);

        try {
            $outcome = $this->invoker->invoke(
                CartCapability::ADD,
                ['product_id' => $productId, 'quantity' => $quantity],
                $record,
                $this->sessions->context($record, Scalar::keyed($body['page'] ?? null)),
                $note,
            );
        } catch (UnavailableException $unavailable) {
            // The detail is written for the model: it goes to the log, the button gets the summary.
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

    /** Same pair as the bundle's routes: a code for the widget, text as fallback. */
    private function refuse(string $code, int $status): JsonResponse
    {
        return new JsonResponse(['code' => $code, 'message' => $this->trans('error.http.' . $code)], $status);
    }

    /** @return array<string, mixed>|null */
    private function cartFrom(ToolOutcome $outcome): ?array
    {
        foreach ($outcome->events as $event) {
            if (EventType::StateUpdate === $event->type && 'cart' === ($event->data['key'] ?? null)) {
                return \is_array($event->data['value'] ?? null) ? Scalar::keyed($event->data['value']) : null;
            }
        }

        return null;
    }

    private function trans(string $key): string
    {
        return $this->translator->trans('odiseo_shopping_assistant.shop.' . $key);
    }
}
