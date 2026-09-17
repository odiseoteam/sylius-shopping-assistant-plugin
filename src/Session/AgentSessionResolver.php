<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Session;

use Odiseo\AiAgentBundle\Session\SessionConflictException;
use Odiseo\AiAgentBundle\Session\SessionContext;
use Odiseo\AiAgentBundle\Session\SessionRecord;
use Odiseo\AiAgentBundle\Session\SessionStore;
use Odiseo\AiAgentBundle\Session\UnknownSessionException;
use Odiseo\SyliusShoppingAssistantPlugin\Port\ShopperContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * Resuelve la sesión del agente a la que pertenece un request y la retiene para que el listener
 * la escriba al terminar la respuesta; las rutas nunca llaman a save.
 *
 * Después de la ruta de inicio, un request lleva el id de sesión y nada más. El principal vive
 * en el registro, así que ningún request ni argumento de tool puede nombrar a otro.
 */
final class AgentSessionResolver
{
    public const HEADER = 'X-Session-Id';

    private ?SessionRecord $record = null;

    public function __construct(
        private readonly SessionStore $sessions,
        private readonly ShopperContext $shopper,
        private readonly string $timezone,
    ) {
    }

    /** El principal sale del firewall shop (cliente logueado o invitado), nunca del request. */
    public function start(): SessionRecord
    {
        return $this->record = $this->sessions->start($this->shopper->principalId());
    }

    public function resolve(Request $request): SessionRecord
    {
        $sessionId = (string) $request->headers->get(self::HEADER, '');
        if ('' === $sessionId) {
            throw new UnauthorizedHttpException('Session', 'Start a session first (POST /agent/session).');
        }

        try {
            $record = $this->sessions->require($sessionId);
        } catch (UnknownSessionException $unknown) {
            throw new UnauthorizedHttpException('Session', 'Unknown session.', $unknown);
        }

        // Un invitado que se logueó (o al revés) cambió de principal: la sesión vieja no le sirve.
        if ($record->principalId !== $this->shopper->principalId()) {
            throw new UnauthorizedHttpException('Session', 'The session belongs to another principal; start a new one.');
        }

        return $this->record = $record;
    }

    public function context(SessionRecord $record, ?Request $request = null): SessionContext
    {
        $surface = null !== $request ? ($request->toArray()['page'] ?? null) : null;

        return new SessionContext(
            sessionId: $record->sessionId,
            principalId: $record->principalId,
            timezone: $this->timezone,
            surface: \is_array($surface) ? $surface : [],
            guest: $this->shopper->isGuest(),
        );
    }

    public function save(): void
    {
        if (null === $this->record) {
            return;
        }

        try {
            $this->sessions->save($this->record);
        } catch (SessionConflictException $conflict) {
            throw new ConflictHttpException('The session changed; retry.', $conflict);
        } finally {
            $this->record = null;
        }
    }
}
