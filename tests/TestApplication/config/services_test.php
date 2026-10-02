<?php

declare(strict_types=1);

use Doctrine\DBAL\Connection;
use Odiseo\AiConversationalAgentBundle\Bridge\Symfony\OdiseoAiConversationalAgentBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Provider\ScriptedModelProvider;

return function (ContainerConfigurator $container) {
    // Tests script the turns they expect: the scripted provider is the platform "scripted", which
    // config.yaml gives every role under test and TEST_APP_MODEL_PROVIDER picks outside them.
    $services = $container->services();
    $services->set(ScriptedModelProvider::class)
        ->public()
        ->tag(OdiseoAiConversationalAgentBundle::PROVIDER_TAG, ['platform' => 'scripted']);

    $isTest = str_starts_with($container->env(), 'test');

    if (!$isTest) {
        return;
    }

    // dama/doctrine-test-bundle wraps each test in a transaction; nested ones need savepoints.
    // DBAL 4 always uses them, and DoctrineBundle 3 drops the option.
    if (method_exists(Connection::class, 'getEventManager')) {
        $container->extension('doctrine', ['dbal' => ['connections' => ['default' => ['use_savepoints' => true]]]]);
    }

    $container->import('../../../vendor/sylius/sylius/src/Sylius/Behat/Resources/config/services.xml');
    $container->import('@OdiseoSyliusShoppingAssistantPlugin/tests/Behat/Resources/services.xml');
};
