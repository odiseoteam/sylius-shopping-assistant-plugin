<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\SyliusShoppingAssistantPlugin\Model\CreditedLine;
use Sylius\Component\Core\Model\OrderItemInterface;

/**
 * Written by OrderAttributor with plain SQL, so the conversation's row and version stay untouched.
 * Mapping in config/doctrine/AgentOrderItem.orm.xml.
 */
class AgentOrderItem implements AgentOrderItemInterface
{
    protected ?int $id = null;

    protected ?AgentConversationInterface $conversation = null;

    protected ?OrderItemInterface $orderItem = null;

    protected int $units = 0;

    protected ?\DateTimeImmutable $createdAt = null;

    protected ?\DateTimeImmutable $updatedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getConversation(): ?AgentConversationInterface
    {
        return $this->conversation;
    }

    public function setConversation(?AgentConversationInterface $conversation): void
    {
        $this->conversation = $conversation;
    }

    public function getOrderItem(): ?OrderItemInterface
    {
        return $this->orderItem;
    }

    public function setOrderItem(?OrderItemInterface $orderItem): void
    {
        $this->orderItem = $orderItem;
    }

    public function getUnits(): int
    {
        return $this->units;
    }

    public function setUnits(int $units): void
    {
        $this->units = $units;
    }

    public function creditedUnits(): int
    {
        return CreditedLine::units($this->units, $this->orderItem?->getQuantity() ?? 0);
    }

    public function creditedTotal(): int
    {
        return CreditedLine::total($this->units, $this->orderItem?->getQuantity() ?? 0, $this->orderItem?->getTotal() ?? 0);
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }
}
