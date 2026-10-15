<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Console;

use Odiseo\AiConversationalAgentBundle\Host\ConsoleEnvironmentInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * Sylius keeps the cart and customer in the PHP session, so the console pushes a request with an
 * in-memory session. The console guest keeps its cart for the whole run; preparing again starts
 * a new main request, so the channel and the cart Sylius caches per request start over.
 */
final class ConsoleShopSession implements ConsoleEnvironmentInterface
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly string $shopHost,
    ) {
    }

    public function prepare(): void
    {
        while (null !== $this->requestStack->pop()) {
        }

        $request = Request::create('https://' . $this->shopHost . '/');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $this->requestStack->push($request);
    }
}
