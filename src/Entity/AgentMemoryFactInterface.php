<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\MemoryFactInterface;
use Sylius\Resource\Model\ResourceInterface;

interface AgentMemoryFactInterface extends MemoryFactInterface, ResourceInterface
{
}
