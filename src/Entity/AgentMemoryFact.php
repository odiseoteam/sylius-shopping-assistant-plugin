<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\MemoryFact;

/** A memory fact per subject. No customer relation: the subject outlives the conversation. */
class AgentMemoryFact extends MemoryFact implements AgentMemoryFactInterface
{
}
