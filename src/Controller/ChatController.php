<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Controller;

use Odiseo\AiAgentBundle\Agent\AgentLoop;
use Odiseo\AiAgentBundle\Agent\Transcript;
use Odiseo\AiAgentBundle\Provider\AuthenticationException;
use Odiseo\AiAgentBundle\Streaming\AgentEvent;
use Odiseo\AiAgentBundle\Streaming\SseEncoder;
use Odiseo\SyliusShoppingAssistantPlugin\Port\CartOperator;
use Odiseo\SyliusShoppingAssistantPlugin\Session\AgentSessionResolver;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Un turno, en Server-Sent Events. El registro se muta mientras corre el turno y se escribe en
 * kernel.terminate, que dispara cuando el stream terminó; la extracción de memoria corre
 * después, en el mismo request, porque una falla ahí no tiene que llegarle al cliente.
 */
final class ChatController
{
    /** Goes into the prompt, not to the shopper: it stays in the prompt's own language. */
    private const APP_EVENTS_LABEL = 'What happened in the store';

    public function __construct(
        private readonly AgentSessionResolver $sessions,
        private readonly AgentLoop $agent,
        private readonly CartOperator $cart,
        private readonly LoggerInterface $logger,
        private readonly RateLimiterFactoryInterface $perIp,
        private readonly RateLimiterFactoryInterface $perSession,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function chat(Request $request): Response
    {
        $record = $this->sessions->resolve($request);

        if (!$this->perIp->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()
            || !$this->perSession->create($record->sessionId)->consume()->isAccepted()) {
            return new JsonResponse(['error' => $this->trans('error.http.too_many_messages')], 429);
        }

        $message = trim((string) ($request->toArray()['message'] ?? ''));
        if ('' === $message) {
            return new JsonResponse(['error' => $this->trans('error.http.empty_message')], 400);
        }

        // La sesión PHP se guarda al emitir la respuesta: un carrito creado durante el stream
        // no quedaría asociado al invitado, así que se persiste antes.
        $this->cart->ensureCart();

        $session = $this->sessions->context($record, $request);
        $record->messages[] = Transcript::userTurn($message, $record->pendingAppEvents, self::APP_EVENTS_LABEL);
        $record->pendingAppEvents = [];

        $response = new StreamedResponse(function () use ($record, $session): void {
            // Un buffer de salida abierto (output_buffering del SAPI) retiene los eventos hasta
            // el final del turno; se cierra antes de emitir el primero.
            while (ob_get_level() > 0) {
                ob_end_flush();
            }

            try {
                foreach ($this->agent->streamTurn($record->messages, $session, $record->state) as $event) {
                    if ('turn_complete' === $event->type->value && 0 !== ($event->data['results_cleared'] ?? 0)) {
                        // Cambiaron mensajes anteriores: la transcripción se reescribe entera.
                        $record->storedMessages = 0;
                    }
                    $this->write(SseEncoder::encode($event));
                }
            } catch (AuthenticationException $failed) {
                $this->logger->error('the model credential was rejected', ['exception' => $failed]);
                $this->write(SseEncoder::encode(AgentEvent::error($this->trans('error.http.not_configured'))));

                return;
            } catch (\Throwable $failed) {
                $this->logger->error('the agent turn failed', ['exception' => $failed]);
                $this->write(SseEncoder::encode(AgentEvent::error($this->trans('error.http.turn_failed'))));

                return;
            }

            $this->agent->updateMemory($record->messages, $session);
        });

        $response->headers->set('Content-Type', 'text/event-stream');
        $response->headers->set('Cache-Control', 'no-cache');
        $response->headers->set('X-Accel-Buffering', 'no');

        return $response;
    }

    private function write(string $frame): void
    {
        echo $frame;
        flush();
    }

    private function trans(string $key): string
    {
        return $this->translator->trans($key, [], 'OdiseoSyliusShoppingAssistant');
    }
}
