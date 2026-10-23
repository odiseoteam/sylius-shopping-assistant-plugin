<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Settings;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Restricted access: while it is on, the assistant is open only to a session that came in with
 * the token. An empty token keeps it closed for everyone.
 */
final class AssistantAccess
{
    public const SESSION_KEY = 'odiseo_shopping_assistant.access';

    public function __construct(
        private readonly RequestStack $requests,
        private readonly bool $restricted,
        private readonly string $token,
        private readonly string $queryParameter,
    ) {
    }

    public function restricted(): bool
    {
        return $this->restricted;
    }

    public function queryParameter(): string
    {
        return $this->queryParameter;
    }

    public function matches(mixed $value): bool
    {
        return '' !== $this->token && \is_string($value) && hash_equals($this->token, $value);
    }

    public function grant(SessionInterface $session): void
    {
        $session->set(self::SESSION_KEY, true);
    }

    public function isOpen(): bool
    {
        if (!$this->restricted) {
            return true;
        }

        // Without a session cookie there is no grant to read, and reading would start a session.
        $request = $this->requests->getMainRequest();
        if (null === $request || !$request->hasPreviousSession()) {
            return false;
        }

        return true === $request->getSession()->get(self::SESSION_KEY);
    }
}
