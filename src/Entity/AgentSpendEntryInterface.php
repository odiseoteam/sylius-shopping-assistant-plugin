<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\SpendEntryInterface;
use Sylius\Resource\Model\ResourceInterface;

interface AgentSpendEntryInterface extends SpendEntryInterface, ResourceInterface
{
}
