<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\SpendEntry;

/** Una llamada al modelo cobrada. La sesión es un string: los techos suman aunque la sesión ya no exista. */
class AgentSpendEntry extends SpendEntry implements AgentSpendEntryInterface
{
}
