<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\ConversationInitializer;
use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\ConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Port\ShopperContext;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Channel\Context\ChannelNotFoundException;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Links a new conversation to the shop's channel and customer while the shopper is at hand. The
 * core only stores the principal string.
 */
final class SyliusConversationInitializer implements ConversationInitializer
{
    public function __construct(
        private readonly ShopperContext $shopper,
        private readonly ChannelContextInterface $channelContext,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function initialize(ConversationInterface $conversation): void
    {
        // Outside a request there is no shopper to read, and no session to touch.
        if (!$conversation instanceof AgentConversationInterface || null === $this->requestStack->getCurrentRequest()) {
            return;
        }

        // Leave conversations that aren't the current shopper's (console, jobs) as they are.
        if ($conversation->getPrincipalId() !== $this->shopper->principalId()) {
            return;
        }

        $conversation->setCustomer($this->shopper->customer());

        try {
            $conversation->setChannel($this->channelContext->getChannel());
        } catch (ChannelNotFoundException) {
        }
    }
}
