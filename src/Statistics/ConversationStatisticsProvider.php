<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Statistics;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\SpendEntryInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Sylius\Component\Core\Model\OrderInterface;

/**
 * Cohorte por fecha de inicio: cuenta las conversaciones que empezaron en el período y lo que
 * salió de ellas, compren cuando compren. Así cada número se reproduce en la grilla con el
 * mismo rango. Las etapas son las de ConversationStage; el ingreso cuenta cada pedido una vez
 * aunque lo hayan tocado dos conversaciones.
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

    public function provide(StatisticsPeriod $period): ConversationStatistics
    {
        /** @var array{conversations: int|string, carted: int|string|null, ordered: int|string|null} $counts */
        $counts = $this->em->createQueryBuilder()
            ->select('COUNT(c.id) AS conversations')
            ->addSelect(\sprintf('SUM(CASE WHEN %s THEN 0 ELSE 1 END) AS carted', ConversationStage::Browsing->condition('o')))
            ->addSelect(\sprintf('SUM(CASE WHEN %s THEN 1 ELSE 0 END) AS ordered', ConversationStage::Ordered->condition('o')))
            ->from($this->conversationClass, 'c')
            ->leftJoin('c.order', 'o')
            ->where('c.createdAt >= :from AND c.createdAt < :to')
            ->setParameter('from', $period->from)
            ->setParameter('to', $period->end())
            ->getQuery()
            ->getSingleResult();

        /** @var list<array{currency: string, revenue: int|string, orders: int|string}> $rows */
        $rows = $this->em->createQueryBuilder()
            ->select('o.currencyCode AS currency', 'SUM(o.total) AS revenue', 'COUNT(o.id) AS orders')
            ->from($this->orderClass, 'o')
            ->where(ConversationStage::Ordered->condition('o'))
            ->andWhere(\sprintf('o.id IN (%s)', $this->started('IDENTITY(s.order)')->getDQL()))
            ->groupBy('o.currencyCode')
            ->setParameter('from', $period->from)
            ->setParameter('to', $period->end())
            ->getQuery()
            ->getArrayResult();

        $sales = [];
        foreach ($rows as $row) {
            $sales[$row['currency']] = ['revenue' => (int) $row['revenue'], 'orders' => (int) $row['orders']];
        }

        $spend = $this->em->createQueryBuilder()
            ->select('SUM(e.usd)')
            ->from($this->spendEntryClass, 'e')
            ->where(\sprintf('e.sessionId IN (%s)', $this->started('s.sessionId')->getDQL()))
            ->setParameter('from', $period->from)
            ->setParameter('to', $period->end())
            ->getQuery()
            ->getSingleScalarResult();

        return new ConversationStatistics(
            (int) $counts['conversations'],
            (int) $counts['carted'],
            (int) $counts['ordered'],
            $sales,
            (float) $spend,
        );
    }

    /** Subconsulta de las conversaciones del período, para usar dentro de un IN. */
    private function started(string $select): QueryBuilder
    {
        return $this->em->createQueryBuilder()
            ->select($select)
            ->from($this->conversationClass, 's')
            ->where('s.createdAt >= :from AND s.createdAt < :to');
    }
}
