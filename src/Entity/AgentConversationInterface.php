<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\ConversationInterface;
use Sylius\Component\Customer\Model\CustomerInterface;
use Sylius\Resource\Model\ResourceInterface;

/** La sesión del agente del core, más el cliente de la tienda cuando lo hubo. */
interface AgentConversationInterface extends ConversationInterface, ResourceInterface
{
    public function getCustomer(): ?CustomerInterface;

    public function setCustomer(?CustomerInterface $customer): void;
}
