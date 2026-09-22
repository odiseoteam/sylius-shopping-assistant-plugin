<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\MemoryFact;

/** Un hecho de memoria por sujeto. Sin relación al cliente: el sujeto sobrevive a la conversación. */
class AgentMemoryFact extends MemoryFact implements AgentMemoryFactInterface
{
}
