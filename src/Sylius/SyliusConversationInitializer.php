<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\ConversationInitializer;
use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\ConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Port\ShopperContext;

/**
 * Relaciona la conversación con el cliente de la tienda al crearla, cuando el comprador todavía
 * está a mano. El core sólo guarda el principal string, y nadie lo vuelve a desarmar.
 */
final class SyliusConversationInitializer implements ConversationInitializer
{
    public function __construct(private readonly ShopperContext $shopper)
    {
    }

    public function initialize(ConversationInterface $conversation): void
    {
        if (!$conversation instanceof AgentConversationInterface) {
            return;
        }

        // Sin cliente no hay nada que relacionar, y así tampoco se toca la sesión fuera de un request.
        $customer = $this->shopper->customer();
        if (null === $customer) {
            return;
        }

        // Una conversación que no es la del comprador actual (una consola, un job) se deja como vino.
        if ($conversation->getPrincipalId() !== $this->shopper->principalId()) {
            return;
        }

        $conversation->setCustomer($customer);
    }
}
