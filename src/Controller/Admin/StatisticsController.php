<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Controller\Admin;

use Odiseo\SyliusShoppingAssistantPlugin\Statistics\ConversationStatisticsProvider;
use Odiseo\SyliusShoppingAssistantPlugin\Statistics\StatisticsPeriod;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

final class StatisticsController
{
    public function __construct(
        private readonly ConversationStatisticsProvider $provider,
        private readonly Environment $twig,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $period = StatisticsPeriod::fromQuery(
            $request->query->getString('period') ?: null,
            $request->query->getString('from') ?: null,
            $request->query->getString('to') ?: null,
            new \DateTimeImmutable('today'),
        );

        return new Response($this->twig->render('@OdiseoSyliusShoppingAssistantPlugin/admin/statistics/index.html.twig', [
            'period' => $period,
            'statistics' => $this->provider->provide($period),
        ]));
    }
}
