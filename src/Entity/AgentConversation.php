<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\Conversation;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Customer\Model\CustomerInterface;

/**
 * La sesión del agente como la ve la tienda. El cliente lo llena SyliusConversationInitializer
 * al persistir; un invitado lo deja en null y se identifica por el principal. El pedido lo ata
 * SyliusOrderAttributor cuando el agente toca el carrito, y no se rehace al completarse: en
 * Sylius el carrito y el pedido son la misma entidad.
 * Tabla y relaciones en config/doctrine/AgentConversation.orm.xml.
 */
class AgentConversation extends Conversation implements AgentConversationInterface
{
    protected ?CustomerInterface $customer = null;
    protected ?OrderInterface $order = null;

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

    public function getStage(): ConversationStage
    {
        return ConversationStage::of($this);
    }
}
