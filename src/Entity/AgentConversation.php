<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\Conversation;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Customer\Model\CustomerInterface;

/**
 * The agent session as the shop sees it. SyliusConversationInitializer sets the channel and the
 * customer on persist; guests keep the customer null and are identified by the principal. SyliusOrderAttributor links
 * the order when the agent touches the cart; in Sylius the cart and the order are one entity.
 * Mapping in config/doctrine/AgentConversation.orm.xml.
 */
class AgentConversation extends Conversation implements AgentConversationInterface
{
    protected ?ChannelInterface $channel = null;

    protected ?CustomerInterface $customer = null;

    protected ?OrderInterface $order = null;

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

    public function getStage(): ConversationStage
    {
        return ConversationStage::of($this);
    }
}
