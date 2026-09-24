<?php

declare(strict_types=1);

use Odiseo\AiConversationalAgentBundle\Bridge\Symfony\OdiseoAiConversationalAgentBundle;
use Odiseo\SyliusShoppingAssistantPlugin\OdiseoSyliusShoppingAssistantPlugin;
use DAMA\DoctrineTestBundle\DAMADoctrineTestBundle;

return [
    OdiseoAiConversationalAgentBundle::class => ['all' => true],
    OdiseoSyliusShoppingAssistantPlugin::class => ['all' => true],
    DAMADoctrineTestBundle::class => ['test' => true],
];
