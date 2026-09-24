<?php

declare(strict_types=1);

use Odiseo\AiConversationalAgentBundle\Provider\ModelProvider;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Provider\ScriptedModelProvider;

return function (ContainerConfigurator $container) {
    // The test application never calls a real model: tests script the turns they expect.
    $services = $container->services();
    $services->set(ScriptedModelProvider::class)->public();
    $services->alias(ModelProvider::class, ScriptedModelProvider::class);

    if (!str_starts_with($container->env(), 'test')) {
        return;
    }

    $container->import('../../../vendor/sylius/sylius/src/Sylius/Behat/Resources/config/services.xml');
    $container->import('@OdiseoSyliusShoppingAssistantPlugin/tests/Behat/Resources/services.xml');
};
