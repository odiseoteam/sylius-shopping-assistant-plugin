<?php

declare(strict_types=1);

use Doctrine\DBAL\Connection;
use Odiseo\AiConversationalAgentBundle\Provider\ModelProvider;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Provider\ScriptedModelProvider;

return function (ContainerConfigurator $container) {
    // Tests script the turns they expect; outside them, TEST_APP_MODEL_PROVIDER picks the model.
    $services = $container->services();
    $services->set(ScriptedModelProvider::class)->public();

    $isTest = str_starts_with($container->env(), 'test');
    $provider = $isTest ? 'scripted' : ($_SERVER['TEST_APP_MODEL_PROVIDER'] ?? 'scripted');
    // anthropic keeps the bundle's alias to its Anthropic adapter.
    if ('scripted' === $provider) {
        $services->alias(ModelProvider::class, ScriptedModelProvider::class);
    } elseif ('anthropic' !== $provider) {
        throw new \InvalidArgumentException(sprintf('Unknown TEST_APP_MODEL_PROVIDER "%s": use scripted or anthropic.', $provider));
    }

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
