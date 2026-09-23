<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\Message;

/** A transcript message. Mapping in config/doctrine/AgentMessage.orm.xml. */
class AgentMessage extends Message implements AgentMessageInterface
{
}
