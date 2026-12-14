<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Statistics;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\SpendEntryInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentOrderItemInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Odiseo\SyliusShoppingAssistantPlugin\Model\CreditedLine;
use Sylius\Component\Channel\Model\ChannelInterface;

/**
 * Cohort by start date: counts the conversations started in the period (and channel, if given)
 * and what came of them, whenever the order happened. The grid shows the same numbers for the same range. Stages come
 * from ConversationStage; revenue counts each order once, even if two conversations touched it.
 */
final class ConversationStatisticsProvider
{
    /**
     * @param class-string<AgentConversationInterface> $conversationClass
     * @param class-string<AgentOrderItemInterface>    $itemClass
     * @param class-string<SpendEntryInterface>        $spendEntryClass
     */
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly string $conversationClass,
        private readonly string $itemClass,
        private readonly string $spendEntryClass,
    ) {
    }

    public function provide(StatisticsPeriod $period, ?ChannelInterface $channel = null): ConversationStatistics
    {
        /** @var array{conversations: int|string, carted: int|string|null, awaiting: int|string|null, ordered: int|string|null} $counts */
        $counts = $this->filtered($this->em->createQueryBuilder()
            ->select('COUNT(s.id) AS conversations')
            ->addSelect(\sprintf('SUM(CASE WHEN %s THEN 0 ELSE 1 END) AS carted', ConversationStage::Browsing->condition('s', $this->itemClass)))
            ->addSelect(\sprintf('SUM(CASE WHEN %s THEN 1 ELSE 0 END) AS awaiting', ConversationStage::AwaitingPayment->condition('s', $this->itemClass)))
            ->addSelect(\sprintf('SUM(CASE WHEN %s THEN 1 ELSE 0 END) AS ordered', ConversationStage::Ordered->condition('s', $this->itemClass)))
            ->from($this->conversationClass, 's'), $period, $channel)
            ->getQuery()
            ->getSingleResult();

        // Credited in PHP: integer division differs between platforms.
        /** @var list<array{orderId: int|string, currency: string, total: int|string, quantity: int|string, units: int|string}> $lines */
        $lines = $this->filtered($this->em->createQueryBuilder()
            ->select('IDENTITY(i.order) AS orderId', 'o.currencyCode AS currency', 'i.total AS total', 'i.quantity AS quantity', 'a.units AS units')
            ->from($this->itemClass, 'a')
            ->innerJoin('a.conversation', 's')
            ->innerJoin('a.orderItem', 'i')
            ->innerJoin('i.order', 'o')
            ->andWhere(ConversationStage::placedOrder('o', ConversationStage::SOLD_PAYMENT_STATES)), $period, $channel)
            ->getQuery()
            ->getArrayResult();

        $sales = [];
        $orders = [];
        foreach ($lines as $line) {
            $currency = $line['currency'];
            $sales[$currency]['revenue'] = ($sales[$currency]['revenue'] ?? 0) + CreditedLine::total((int) $line['units'], (int) $line['quantity'], (int) $line['total']);
            $orders[$currency][(int) $line['orderId']] = true;
        }
        foreach ($sales as $currency => $sale) {
            $sales[$currency] = ['revenue' => $sale['revenue'], 'orders' => \count($orders[$currency] ?? [])];
        }
        ksort($sales);

        $spend = $this->withParameters($this->em->createQueryBuilder()
            ->select('SUM(e.usd)')
            ->from($this->spendEntryClass, 'e')
            ->where(\sprintf('e.sessionId IN (%s)', $this->started('s.sessionId', $period, $channel)->getDQL())), $period, $channel)
            ->getQuery()
            ->getSingleScalarResult();

        return new ConversationStatistics(
            (int) $counts['conversations'],
            (int) $counts['carted'],
            (int) $counts['ordered'],
            $sales,
            (float) $spend,
            (int) $counts['awaiting'],
        );
    }

    /** Subquery of the period's conversations, for use inside IN. */
    private function started(string $select, StatisticsPeriod $period, ?ChannelInterface $channel): QueryBuilder
    {
        return $this->filtered($this->em->createQueryBuilder()
            ->select($select)
            ->from($this->conversationClass, 's'), $period, $channel);
    }

    /** Restricts `s` to the period, by its $dateField, and the channel. */
    private function filtered(QueryBuilder $query, StatisticsPeriod $period, ?ChannelInterface $channel, string $dateField = 'createdAt'): QueryBuilder
    {
        $query->andWhere(\sprintf('s.%1$s >= :from AND s.%1$s < :to', $dateField));
        if (null !== $channel) {
            $query->andWhere('s.channel = :channel');
        }

        return $this->withParameters($query, $period, $channel);
    }

    private function withParameters(QueryBuilder $query, StatisticsPeriod $period, ?ChannelInterface $channel): QueryBuilder
    {
        $query->setParameter('from', $period->from)->setParameter('to', $period->end());
        if (null !== $channel) {
            $query->setParameter('channel', $channel);
        }

        return $query;
    }
}
