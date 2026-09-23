<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Controller\Admin;

use Odiseo\SyliusShoppingAssistantPlugin\Statistics\ConversationStatisticsProvider;
use Odiseo\SyliusShoppingAssistantPlugin\Statistics\StatisticsPeriod;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Channel\Repository\ChannelRepositoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

final class StatisticsController
{
    /** @param ChannelRepositoryInterface<ChannelInterface> $channels */
    public function __construct(
        private readonly ConversationStatisticsProvider $provider,
        private readonly ChannelRepositoryInterface $channels,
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

        // An unknown code falls back to all channels.
        $code = $request->query->getString('channel');
        $channel = '' === $code ? null : $this->channels->findOneByCode($code);

        return new Response($this->twig->render('@OdiseoSyliusShoppingAssistantPlugin/admin/statistics/index.html.twig', [
            'period' => $period,
            'channel' => $channel,
            'channels' => $this->channels->findAll(),
            'statistics' => $this->provider->provide($period, $channel),
        ]));
    }
}
