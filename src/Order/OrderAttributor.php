<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Order;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentOrderItemInterface;
use Psr\Log\LoggerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Order\Context\CartNotFoundException;

/**
 * Links the conversation to the session cart and records the lines the agent put units into.
 * Runs on every add, not just the first: if someone comes back in another conversation on the
 * same cart, the cart and each line it touches go to the last one.
 *
 * Plain UPDATEs and INSERTs, never a flush: the conversation's row and version stay untouched,
 * otherwise the turn's save, which checks the version, would fail and the turn would be lost.
 *
 * A failure here must not break the turn: the sale happened, only the report is lost.
 */
final class OrderAttributor implements OrderAttributorInterface
{
    /**
     * @param class-string<AgentConversationInterface> $conversationClass
     * @param class-string<AgentOrderItemInterface>    $itemClass
     */
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CartContextInterface $cartContext,
        private readonly LoggerInterface $logger,
        private readonly string $conversationClass,
        private readonly string $itemClass,
    ) {
    }

    public function attributeCart(string $sessionId): void
    {
        try {
            $cart = $this->cart();
            if (null === $cart) {
                return;
            }

            $this->em->createQueryBuilder()
                ->update($this->conversationClass, 'c')
                ->set('c.order', ':order')
                ->where('c.sessionId = :session')
                ->setParameter('order', $cart->getId())
                ->setParameter('session', $sessionId)
                ->getQuery()
                ->execute();
        } catch (\Throwable $failed) {
            $this->logger->error('the cart could not be attributed to the conversation', [
                'session' => $sessionId,
                'exception' => $failed,
            ]);
        }
    }

    public function attributeItem(string $sessionId, string $variantCode, int $units): void
    {
        if ($units <= 0) {
            return;
        }

        try {
            $item = $this->line($variantCode);
            $conversationId = null === $item ? null : $this->conversationId($sessionId);
            if (null === $item || null === $conversationId) {
                return;
            }

            if ($this->credit($item, $conversationId, $units)) {
                return;
            }

            try {
                $this->insert($item, $conversationId, $units);
            } catch (UniqueConstraintViolationException) {
                // Another request inserted the row in between; add to it instead.
                $this->credit($item, $conversationId, $units);
            }
        } catch (\Throwable $failed) {
            $this->logger->error('the cart line could not be attributed to the conversation', [
                'session' => $sessionId,
                'variant' => $variantCode,
                'exception' => $failed,
            ]);
        }
    }

    private function cart(): ?OrderInterface
    {
        try {
            $cart = $this->cartContext->getCart();
        } catch (CartNotFoundException) {
            return null;
        }

        return $cart instanceof OrderInterface && null !== $cart->getId() ? $cart : null;
    }

    private function line(string $variantCode): ?OrderItemInterface
    {
        foreach ($this->cart()?->getItems() ?? [] as $item) {
            if (null !== $item->getId() && $item->getVariant()?->getCode() === $variantCode) {
                return $item;
            }
        }

        return null;
    }

    private function conversationId(string $sessionId): ?int
    {
        $id = $this->em->createQueryBuilder()
            ->select('c.id')
            ->from($this->conversationClass, 'c')
            ->where('c.sessionId = :session')
            ->setParameter('session', $sessionId)
            ->getQuery()
            ->getOneOrNullResult(AbstractQuery::HYDRATE_SINGLE_SCALAR);

        return is_numeric($id) ? (int) $id : null;
    }

    /** Moves an existing row to this conversation and adds the units, up to what the line holds. */
    private function credit(OrderItemInterface $item, int $conversationId, int $units): bool
    {
        $updated = $this->em->createQueryBuilder()
            ->update($this->itemClass, 'a')
            ->set('a.conversation', ':conversation')
            ->set('a.units', 'CASE WHEN a.units + :units > :quantity THEN :quantity ELSE a.units + :units END')
            ->set('a.updatedAt', ':now')
            ->where('a.orderItem = :item')
            ->setParameter('conversation', $conversationId)
            ->setParameter('units', $units)
            ->setParameter('quantity', $item->getQuantity())
            ->setParameter('now', new \DateTimeImmutable(), Types::DATETIME_IMMUTABLE)
            ->setParameter('item', $item->getId())
            ->getQuery()
            ->execute();

        return $updated > 0;
    }

    private function insert(OrderItemInterface $item, int $conversationId, int $units): void
    {
        $metadata = $this->em->getClassMetadata($this->itemClass);
        $now = new \DateTimeImmutable();

        $row = [
            $metadata->getSingleAssociationJoinColumnName('conversation') => $conversationId,
            $metadata->getSingleAssociationJoinColumnName('orderItem') => $item->getId(),
            $metadata->getColumnName('units') => min($units, $item->getQuantity()),
            $metadata->getColumnName('createdAt') => $now,
            $metadata->getColumnName('updatedAt') => $now,
        ];
        $types = [Types::INTEGER, Types::INTEGER, Types::INTEGER, Types::DATETIME_IMMUTABLE, Types::DATETIME_IMMUTABLE];

        // A sequence (PostgreSQL) gives the id up front; an auto-increment column fills it in.
        if (!$metadata->idGenerator->isPostInsertGenerator()) {
            $row = [$metadata->getSingleIdentifierColumnName() => $metadata->idGenerator->generateId($this->em, null)] + $row;
            array_unshift($types, Types::INTEGER);
        }

        $this->em->getConnection()->insert($metadata->getTableName(), $row, $types);
    }
}
