<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\EventListener;

use Odiseo\SyliusShoppingAssistantPlugin\Settings\AssistantAccess;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * While access is restricted: the token in the query string opens the assistant for the session
 * and the page is reloaded without it, so the token stays out of history and shared links. A
 * response to a session with access is marked private and not storable, so no cache serves its
 * widget to another visitor; every other response keeps its own headers.
 */
final class AssistantAccessListener
{
    public function __construct(private readonly AssistantAccess $access)
    {
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $parameter = $this->access->queryParameter();
        if (!$event->isMainRequest() || !$this->access->restricted() || !$request->query->has($parameter)) {
            return;
        }

        if ($this->access->matches($request->query->all()[$parameter]) && $request->hasSession()) {
            $this->access->grant($request->getSession());
        }

        if ($request->isMethodSafe()) {
            $response = new RedirectResponse($this->withoutParameter($request, $parameter));
            $this->markPrivate($response);
            $event->setResponse($response);
        }
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if ($event->isMainRequest() && $this->access->restricted() && $this->access->isOpen()) {
            $this->markPrivate($event->getResponse());
        }
    }

    private function markPrivate(Response $response): void
    {
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
    }

    // Relative, so a proxy that hides the scheme or the public host does not change where it goes;
    // one leading slash, or "//host" would send the browser to another site.
    private function withoutParameter(Request $request, string $parameter): string
    {
        $query = $request->query->all();
        unset($query[$parameter]);
        $path = '/' . ltrim($request->getBaseUrl() . $request->getPathInfo(), '/\\');

        return $path . ([] === $query ? '' : '?' . http_build_query($query));
    }
}
