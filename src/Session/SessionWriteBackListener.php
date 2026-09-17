<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Session;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

/**
 * El registro se escribe una vez enviada la respuesta — después de que un turno en streaming
 * terminó — así un turno y una acción del sitio quedan las dos, y una ruta que sólo leyó no
 * escribe nada.
 */
final readonly class SessionWriteBackListener
{
    public function __construct(
        private AgentSessionResolver $sessions,
        private LoggerInterface $logger,
    ) {
    }

    #[AsEventListener(event: TerminateEvent::class)]
    public function onTerminate(TerminateEvent $event): void
    {
        try {
            $this->sessions->save();
        } catch (\Throwable $failed) {
            // La respuesta ya salió; no queda a quién avisarle.
            $this->logger->error('the agent session could not be written back', ['exception' => $failed]);
        }
    }
}
