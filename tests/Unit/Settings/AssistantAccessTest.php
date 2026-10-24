<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Settings;

use Odiseo\SyliusShoppingAssistantPlugin\EventListener\AssistantAccessListener;
use Odiseo\SyliusShoppingAssistantPlugin\Settings\AssistantAccess;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class AssistantAccessTest extends TestCase
{
    public function testUnrestrictedAccessIsOpenWithoutASession(): void
    {
        [$access] = $this->access(false, 'secret', $this->request('/'));

        self::assertTrue($access->isOpen());
    }

    public function testRestrictedAccessIsClosedUntilTheTokenOpensTheSession(): void
    {
        $request = $this->request('/products/tree?asistente=secret&page=2');
        [$access, $listener] = $this->access(true, 'secret', $request);
        self::assertFalse($access->isOpen());

        $event = $this->requestEvent($request);
        $listener->onKernelRequest($event);

        $redirect = $event->getResponse();
        self::assertNotNull($redirect);
        self::assertSame('/products/tree?page=2', $redirect->headers->get('Location'));
        self::assertTrue($redirect->headers->hasCacheControlDirective('no-store'));
        self::assertTrue($redirect->headers->hasCacheControlDirective('private'));
        self::assertTrue($access->isOpen());
    }

    public function testAWrongTokenIsDroppedFromTheUrlAndOpensNothing(): void
    {
        $request = $this->request('/?asistente=guess');
        [$access, $listener] = $this->access(true, 'secret', $request);

        $event = $this->requestEvent($request);
        $listener->onKernelRequest($event);

        self::assertSame('/', $event->getResponse()?->headers->get('Location'));
        self::assertFalse($access->isOpen());
    }

    public function testTheRedirectStaysOnTheShop(): void
    {
        $request = $this->request('http://localhost//evil.test/x?asistente=secret');
        [, $listener] = $this->access(true, 'secret', $request);

        $event = $this->requestEvent($request);
        $listener->onKernelRequest($event);

        self::assertSame('/evil.test/x', $event->getResponse()?->headers->get('Location'));
    }

    public function testANewTokenClosesTheSessionsTheOldOneOpened(): void
    {
        $request = $this->request('/');
        [$old] = $this->access(true, 'old', $request);
        $old->grant($request->getSession());
        self::assertTrue($old->isOpen());

        [$new] = $this->access(true, 'new', $request);

        self::assertFalse($new->isOpen());
    }

    public function testAnEmptyTokenKeepsTheAssistantClosed(): void
    {
        $request = $this->request('/?asistente=');
        [$access, $listener] = $this->access(true, '', $request);

        $listener->onKernelRequest($this->requestEvent($request));

        self::assertFalse($access->matches(''));
        self::assertFalse($access->isOpen());
    }

    public function testAResponseToASessionWithAccessIsPrivateAndNotStorable(): void
    {
        $request = $this->request('/');
        [$access, $listener] = $this->access(true, 'secret', $request);
        $access->grant($request->getSession());
        $response = new Response();
        $response->setPublic();
        $response->setMaxAge(600);

        $listener->onKernelResponse(new ResponseEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, $response));

        self::assertTrue($response->headers->hasCacheControlDirective('private'));
        self::assertFalse($response->headers->hasCacheControlDirective('public'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function testAResponseToASessionWithoutAccessKeepsItsHeaders(): void
    {
        $request = $this->request('/');
        [, $listener] = $this->access(true, 'secret', $request);
        $response = new Response();
        $response->setPublic();
        $response->setMaxAge(600);

        $listener->onKernelResponse(new ResponseEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, $response));

        self::assertTrue($response->headers->hasCacheControlDirective('public'));
        self::assertFalse($response->headers->hasCacheControlDirective('no-store'));
    }

    public function testAnUnrestrictedStoreKeepsItsHeaders(): void
    {
        $request = $this->request('/');
        [, $listener] = $this->access(false, 'secret', $request);
        $response = new Response();

        $listener->onKernelResponse(new ResponseEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, $response));

        self::assertFalse($response->headers->hasCacheControlDirective('no-store'));
    }

    /** @return array{AssistantAccess, AssistantAccessListener} */
    private function access(bool $restricted, string $token, Request $request): array
    {
        $requests = new RequestStack();
        $requests->push($request);
        $access = new AssistantAccess($requests, $restricted, $token, 'asistente');

        return [$access, new AssistantAccessListener($access)];
    }

    /** A request whose browser already holds a session cookie. */
    private function request(string $uri): Request
    {
        $session = new Session(new MockArraySessionStorage());
        $request = Request::create($uri, cookies: [$session->getName() => 'id']);
        $request->setSession($session);

        return $request;
    }

    private function requestEvent(Request $request): RequestEvent
    {
        return new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
    }
}
