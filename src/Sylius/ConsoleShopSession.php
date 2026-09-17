<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Odiseo\AiConversationalAgentBundle\Host\ConsoleEnvironment;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * El carrito y el cliente de Sylius viven en la sesión PHP, así que la consola empuja un
 * request con una sesión en memoria: el invitado de la consola tiene su carrito mientras dura
 * la corrida.
 */
final class ConsoleShopSession implements ConsoleEnvironment
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly string $shopHost,
    ) {
    }

    public function prepare(): void
    {
        $request = Request::create('https://'.$this->shopHost.'/');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $this->requestStack->push($request);
    }
}
