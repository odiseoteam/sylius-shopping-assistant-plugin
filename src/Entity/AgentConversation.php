<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\Conversation;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\OrderCheckoutStates;
use Sylius\Component\Customer\Model\CustomerInterface;

/**
 * The agent session as the shop sees it. SyliusConversationInitializer sets the channel and the
 * customer on persist; guests keep the customer null and are identified by the principal. OrderAttributor links
 * the cart the agent last touched and records the lines it put units into; in Sylius the cart and
 * the order are one entity. Mapping in config/doctrine/AgentConversation.orm.xml.
 */
class AgentConversation extends Conversation implements AgentConversationInterface
{
    protected ?ChannelInterface $channel = null;

    protected ?CustomerInterface $customer = null;

    protected ?OrderInterface $order = null;

    /** @var Collection<int, AgentOrderItemInterface> */
    protected Collection $attributedItems;

    public function __construct()
    {
        parent::__construct();

        $this->attributedItems = new ArrayCollection();
    }

    public function getChannel(): ?ChannelInterface
    {
        return $this->channel;
    }

    public function setChannel(?ChannelInterface $channel): void
    {
        $this->channel = $channel;
    }

    public function getCustomer(): ?CustomerInterface
    {
        return $this->customer;
    }

    public function setCustomer(?CustomerInterface $customer): void
    {
        $this->customer = $customer;
    }

    public function getOrder(): ?OrderInterface
    {
        return $this->order;
    }

    public function setOrder(?OrderInterface $order): void
    {
        $this->order = $order;
    }

    public function getOrderNumber(): ?string
    {
        return $this->order?->getNumber();
    }

    /** @return Collection<int, AgentOrderItemInterface> */
    public function getAttributedItems(): Collection
    {
        return $this->attributedItems;
    }

    public function getPlacedOrders(): array
    {
        $orders = [];
        foreach ($this->attributedItems as $item) {
            $order = $item->getOrderItem()?->getOrder();
            if ($order instanceof OrderInterface && OrderCheckoutStates::STATE_COMPLETED === $order->getCheckoutState()) {
                $orders[spl_object_id($order)] = $order;
            }
        }
        $orders = array_values($orders);
        usort($orders, static fn (OrderInterface $a, OrderInterface $b): int => $a->getCheckoutCompletedAt() <=> $b->getCheckoutCompletedAt());

        return $orders;
    }

    public function getOrderNumbers(): array
    {
        return array_values(array_filter(array_map(
            static fn (OrderInterface $order): ?string => $order->getNumber(),
            $this->getPlacedOrders(),
        )));
    }

    public function getStage(): ConversationStage
    {
        return ConversationStage::of($this);
    }
}
