<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\EventListener;

use Odiseo\SyliusShoppingAssistantPlugin\Settings\AssistantAccess;
use Odiseo\SyliusShoppingAssistantPlugin\Settings\ChannelPreferencesInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** The agent's routes answer 404 on a channel whose configuration turns the assistant off, and to a session restricted access keeps out. */
final class AssistantAvailabilityListener
{
    private const ROUTE_PREFIXES = ['odiseo_ai_conversational_agent_', 'odiseo_shopping_assistant_cart_'];

    public function __construct(
        private readonly ChannelPreferencesInterface $preferences,
        private readonly AssistantAccess $access,
    ) {
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $route = $event->getRequest()->attributes->get('_route');
        if (!$event->isMainRequest() || !\is_string($route) || !$this->isAgentRoute($route)) {
            return;
        }

        if (!$this->preferences->enabled()) {
            throw new NotFoundHttpException('The shopping assistant is off on this channel.');
        }

        if (!$this->access->isOpen()) {
            throw new NotFoundHttpException('The shopping assistant is restricted.');
        }
    }

    private function isAgentRoute(string $route): bool
    {
        foreach (self::ROUTE_PREFIXES as $prefix) {
            if (str_starts_with($route, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
