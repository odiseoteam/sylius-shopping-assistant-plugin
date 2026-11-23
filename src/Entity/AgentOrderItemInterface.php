<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Resource\Model\ResourceInterface;

/**
 * An order line the agent put units into, credited to the last conversation that touched it.
 * The row goes with the line: removing it from the cart, or the cart itself, drops the credit.
 */
interface AgentOrderItemInterface extends ResourceInterface
{
    public function getId(): ?int;

    public function getConversation(): ?AgentConversationInterface;

    public function setConversation(?AgentConversationInterface $conversation): void;

    public function getOrderItem(): ?OrderItemInterface;

    public function setOrderItem(?OrderItemInterface $orderItem): void;

    /** The units the agent added, as written; read them through creditedUnits(). */
    public function getUnits(): int;

    public function setUnits(int $units): void;

    /** Never more than the line holds now: units the customer took out are not credited. */
    public function creditedUnits(): int;

    /** The line's total, with its discounts and without shipping, in proportion to the credited units. */
    public function creditedTotal(): int;

    public function getCreatedAt(): ?\DateTimeImmutable;

    public function setCreatedAt(\DateTimeImmutable $createdAt): void;

    public function getUpdatedAt(): ?\DateTimeImmutable;

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): void;
}
