<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Entity;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\Message;

/** Un mensaje del transcript. Tabla y relación en config/doctrine/AgentMessage.orm.xml. */
class AgentMessage extends Message implements AgentMessageInterface
{
}
