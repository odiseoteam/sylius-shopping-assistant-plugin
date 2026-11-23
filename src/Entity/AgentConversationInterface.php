<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Doctrine\Common\Collections\Collection;
use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\ConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Customer\Model\CustomerInterface;
use Sylius\Resource\Model\ResourceInterface;

/** The core's agent session, plus the shop's channel, customer and order when there are any. */
interface AgentConversationInterface extends ConversationInterface, ResourceInterface
{
    public function getChannel(): ?ChannelInterface;

    public function setChannel(?ChannelInterface $channel): void;

    public function getCustomer(): ?CustomerInterface;

    public function setCustomer(?CustomerInterface $customer): void;

    public function getOrder(): ?OrderInterface;

    public function setOrder(?OrderInterface $order): void;

    /** Derived from the order, not stored; null while it is still a cart. */
    public function getOrderNumber(): ?string;

    /** @return Collection<int, AgentOrderItemInterface> */
    public function getAttributedItems(): Collection;

    /**
     * The placed orders holding lines the agent put units into, oldest first.
     *
     * @return list<OrderInterface>
     */
    public function getPlacedOrders(): array;

    /** @return list<string> */
    public function getOrderNumbers(): array;

    /** Derived from the attributed lines and the linked cart, not stored. */
    public function getStage(): ConversationStage;
}
