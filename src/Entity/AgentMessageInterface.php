<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\MessageInterface;
use Sylius\Resource\Model\ResourceInterface;

interface AgentMessageInterface extends MessageInterface, ResourceInterface
{
}
