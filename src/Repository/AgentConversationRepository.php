<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Repository;

use Doctrine\ORM\QueryBuilder;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

/**
 * Grid queries. The funnel stage comes from the attributed lines and the linked cart
 * (ConversationStage), not a column.
 */
class AgentConversationRepository extends EntityRepository
{
    /** The conversation's alias in the grid; the stage filter applies its condition to it. */
    public const ROOT_ALIAS = 'o';

    /** The linked cart, joined so the grid doesn't load it row by row. */
    public const ORDER_ALIAS = 'conversationOrder';

    /**
     * Grid base query. Entities only, since the grid reads each row as an object. Channel, order
     * and customer are joined to avoid a query per row.
     */
    public function createListQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder(self::ROOT_ALIAS)
            ->addSelect('channel')
            ->addSelect(self::ORDER_ALIAS)
            ->addSelect('customer')
            ->leftJoin('o.channel', 'channel')
            ->leftJoin('o.order', self::ORDER_ALIAS)
            ->leftJoin('o.customer', 'customer');
    }

    /**
     * The conversation credited with an order: the one whose line the agent touched last. Several
     * can share a cart when someone comes back another day.
     */
    public function findCreditedFor(int $orderId): ?AgentConversationInterface
    {
        /** @var AgentConversationInterface|null $conversation */
        $conversation = $this->createQueryBuilder('o')
            ->innerJoin('o.attributedItems', 'attributed')
            ->innerJoin('attributed.orderItem', 'item')
            ->where('IDENTITY(item.order) = :order')
            ->setParameter('order', $orderId)
            ->orderBy('attributed.updatedAt', 'DESC')
            ->addOrderBy('attributed.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $conversation;
    }
}
