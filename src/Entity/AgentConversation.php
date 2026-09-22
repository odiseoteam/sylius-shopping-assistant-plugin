<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\Conversation;
use Sylius\Component\Customer\Model\CustomerInterface;

/**
 * La sesión del agente como la ve la tienda. El cliente lo llena SyliusConversationInitializer
 * al persistir; un invitado lo deja en null y se identifica por el principal.
 * Tabla y relaciones en config/doctrine/AgentConversation.orm.xml.
 */
class AgentConversation extends Conversation implements AgentConversationInterface
{
    protected ?CustomerInterface $customer = null;

    public function getCustomer(): ?CustomerInterface
    {
        return $this->customer;
    }

    public function setCustomer(?CustomerInterface $customer): void
    {
        $this->customer = $customer;
    }
}
