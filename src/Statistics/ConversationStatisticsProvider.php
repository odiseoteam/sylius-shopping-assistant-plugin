<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Statistics;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\SpendEntryInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Odiseo\SyliusShoppingAssistantPlugin\Settings\ModelChoices;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Core\Model\OrderInterface;

/**
 * Cohort by start date: counts the conversations started in the period (and channel, if given)
 * and what came of them, whenever the order happened. The grid shows the same numbers for the same range. Stages come
 * from ConversationStage; revenue counts each order once, even if two conversations touched it.
 */
final class ConversationStatisticsProvider
{
    /**
     * @param class-string<AgentConversationInterface> $conversationClass
     * @param class-string<OrderInterface>             $orderClass
     * @param class-string<SpendEntryInterface>        $spendEntryClass
     */
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly string $conversationClass,
        private readonly string $orderClass,
        private readonly string $spendEntryClass,
    ) {
    }

    public function provide(StatisticsPeriod $period, ?ChannelInterface $channel = null): ConversationStatistics
    {
        /** @var array{conversations: int|string, carted: int|string|null, ordered: int|string|null} $counts */
        $counts = $this->filtered($this->em->createQueryBuilder()
            ->select('COUNT(s.id) AS conversations')
            ->addSelect(\sprintf('SUM(CASE WHEN %s THEN 0 ELSE 1 END) AS carted', ConversationStage::Browsing->condition('o')))
            ->addSelect(\sprintf('SUM(CASE WHEN %s THEN 1 ELSE 0 END) AS ordered', ConversationStage::Ordered->condition('o')))
            ->from($this->conversationClass, 's')
            ->leftJoin('s.order', 'o'), $period, $channel)
            ->getQuery()
            ->getSingleResult();

        /** @var list<array{currency: string, revenue: int|string, orders: int|string}> $rows */
        $rows = $this->withParameters($this->em->createQueryBuilder()
            ->select('o.currencyCode AS currency', 'SUM(o.total) AS revenue', 'COUNT(o.id) AS orders')
            ->from($this->orderClass, 'o')
            ->where(ConversationStage::Ordered->condition('o'))
            ->andWhere(\sprintf('o.id IN (%s)', $this->started('IDENTITY(s.order)', $period, $channel)->getDQL()))
            ->groupBy('o.currencyCode'), $period, $channel)
            ->getQuery()
            ->getArrayResult();

        $sales = [];
        foreach ($rows as $row) {
            $sales[$row['currency']] = ['revenue' => (int) $row['revenue'], 'orders' => (int) $row['orders']];
        }

        $spend = $this->withParameters($this->em->createQueryBuilder()
            ->select('SUM(e.usd)')
            ->from($this->spendEntryClass, 'e')
            ->where(\sprintf('e.sessionId IN (%s)', $this->started('s.sessionId', $period, $channel)->getDQL())), $period, $channel)
            ->getQuery()
            ->getSingleScalarResult();

        /** @var list<array{model: ?string, usd: int|string|float|null, calls: int|string}> $byModel */
        $byModel = $this->withParameters($this->em->createQueryBuilder()
            ->select('SUM(e.usd) AS usd', 'COUNT(e.id) AS calls', 'e.model AS model')
            ->from($this->spendEntryClass, 'e')
            ->where(\sprintf('e.sessionId IN (%s)', $this->started('s.sessionId', $period, $channel)->getDQL()))
            ->groupBy('e.model'), $period, $channel)
            ->getQuery()
            ->getArrayResult();
        $models = [];
        foreach ($byModel as $row) {
            $models[] = ['model' => ModelChoices::describe($row['model'] ?? '-'), 'calls' => (int) $row['calls'], 'usd' => (float) $row['usd']];
        }
        usort($models, static fn (array $a, array $b): int => $b['usd'] <=> $a['usd']);

        return new ConversationStatistics(
            (int) $counts['conversations'],
            (int) $counts['carted'],
            (int) $counts['ordered'],
            $sales,
            (float) $spend,
            $models,
        );
    }

    /** Subquery of the period's conversations, for use inside IN. */
    private function started(string $select, StatisticsPeriod $period, ?ChannelInterface $channel): QueryBuilder
    {
        return $this->filtered($this->em->createQueryBuilder()
            ->select($select)
            ->from($this->conversationClass, 's'), $period, $channel);
    }

    /** Restricts conversations `s` to the period and channel. */
    private function filtered(QueryBuilder $query, StatisticsPeriod $period, ?ChannelInterface $channel): QueryBuilder
    {
        $query->andWhere('s.createdAt >= :from AND s.createdAt < :to');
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
