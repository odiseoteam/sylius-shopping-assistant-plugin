<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Repository;

use Doctrine\ORM\QueryBuilder;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

/**
 * Las lecturas de la grilla. El embudo sale del pedido atado (ConversationStage), no de una
 * columna; las estadísticas lo leen igual (ConversationStatisticsProvider).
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
