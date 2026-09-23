<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Repository;

use Doctrine\ORM\QueryBuilder;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;
use Sylius\Component\Core\OrderCheckoutStates;

/**
 * Las lecturas de la grilla y del dashboard. El embudo sale del pedido atado (ConversationStage),
 * no de una columna.
 */
class AgentConversationRepository extends EntityRepository
{
    /** Alias del pedido en la grilla; el filtro de etapa aplica su condición sobre él. */
    public const ORDER_ALIAS = 'conversationOrder';

    /**
     * Base de la grilla: sólo entidades, porque el grid lee cada fila como objeto y arma las
     * acciones con su id. Pedido y cliente van en el mismo SELECT para no consultar por fila.
     */
    public function createListQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('o')
            ->addSelect(self::ORDER_ALIAS)
            ->addSelect('customer')
            ->leftJoin('o.order', self::ORDER_ALIAS)
            ->leftJoin('o.customer', 'customer');
    }

    /**
     * Pedidos asistidos distintos en un rango. Distintos, porque dos conversaciones sobre el
     * mismo carrito apuntan al mismo pedido y sumarlas contaría la venta dos veces.
     */
    public function countAssistedOrders(\DateTimeImmutable $from, \DateTimeImmutable $to): int
    {
        return (int) $this->createQueryBuilder('o')
            ->select('COUNT(DISTINCT conversationOrder.id)')
            ->join('o.order', 'conversationOrder')
            ->where('conversationOrder.checkoutState = :completed')
            ->andWhere('o.createdAt >= :from AND o.createdAt < :to')
            ->setParameter('completed', OrderCheckoutStates::STATE_COMPLETED)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * La conversación que se lleva el crédito de un pedido: la última que lo tocó. Varias pueden
     * apuntar al mismo carrito cuando alguien vuelve otro día.
     */
    public function findCreditedFor(int $orderId): ?AgentConversationInterface
    {
        /** @var AgentConversationInterface|null $conversation */
        $conversation = $this->createQueryBuilder('o')
            ->where('IDENTITY(o.order) = :order')
            ->setParameter('order', $orderId)
            ->orderBy('o.updatedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $conversation;
    }
}
