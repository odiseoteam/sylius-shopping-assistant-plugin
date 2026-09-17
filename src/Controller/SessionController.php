<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Controller;

use Odiseo\SyliusShoppingAssistantPlugin\Port\ShopperContext;
use Odiseo\SyliusShoppingAssistantPlugin\Session\AgentSessionResolver;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/** La única ruta que acuña una sesión. Todo lo que sigue lleva el id y nada más. */
final class SessionController
{
    public function __construct(
        private readonly AgentSessionResolver $sessions,
        private readonly ShopperContext $shopper,
        private readonly RateLimiterFactoryInterface $limiter,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function start(Request $request): JsonResponse
    {
        if (!$this->limiter->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()) {
            return new JsonResponse(['error' => $this->trans('error.http.too_many_sessions')], 429);
        }

        $record = $this->sessions->start();

        return new JsonResponse([
            'session_id' => $record->sessionId,
            'principal' => $this->shopper->isGuest() ? 'guest' : 'customer',
        ], 201);
    }

    private function trans(string $key): string
    {
        return $this->translator->trans($key, [], 'OdiseoSyliusShoppingAssistant');
    }
}
