<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\ConversationInitializer;
use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\ConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Port\ShopperContext;

/**
 * Links a new conversation to the shop customer while the shopper is at hand. The core only
 * stores the principal string.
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

        // No customer, nothing to link; this also avoids touching the session outside a request.
        $customer = $this->shopper->customer();
        if (null === $customer) {
            return;
        }

        // Leave conversations that aren't the current shopper's (console, jobs) as they are.
        if ($conversation->getPrincipalId() !== $this->shopper->principalId()) {
            return;
        }

        $conversation->setCustomer($customer);
    }
}
