<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\SpendEntry;

/** A billed model call. The session is a plain string so caps still add up after it is gone. */
class AgentSpendEntry extends SpendEntry implements AgentSpendEntryInterface
{
}
