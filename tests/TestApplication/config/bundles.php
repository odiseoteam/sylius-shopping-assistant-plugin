<?php

declare(strict_types=1);

use Odiseo\AiConversationalAgentBundle\Bridge\Symfony\OdiseoAiConversationalAgentBundle;
use Odiseo\SyliusShoppingAssistantPlugin\OdiseoSyliusShoppingAssistantPlugin;
use DAMA\DoctrineTestBundle\DAMADoctrineTestBundle;
use Symfony\AI\AiBundle\AiBundle;

return [
    AiBundle::class => ['all' => true],
    OdiseoAiConversationalAgentBundle::class => ['all' => true],
    OdiseoSyliusShoppingAssistantPlugin::class => ['all' => true],
    DAMADoctrineTestBundle::class => ['test' => true],
];
