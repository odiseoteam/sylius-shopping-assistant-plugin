<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * A package built on this plugin that takes its settings under the plugin's own key
 * (`odiseo_sylius_shopping_assistant`). Its bundle registers it in `build()` with
 * OdiseoSyliusShoppingAssistantExtension::addExtender().
 */
interface ConfigurationExtenderInterface
{
    /**
     * The Sylius application name of the package's resources, such as `acme_quotes`: their
     * services, parameters and routes go under it, as the plugin's own go under
     * `odiseo_shopping_assistant`.
     */
    public function applicationName(): string;

    /** Adds the package's sections under the root. */
    public function addConfiguration(ArrayNodeDefinition $root): void;

    /**
     * The package's entities as Sylius resources: name → [model, interface, repository or null,
     * form or null]. A store can swap a model under `resources`, as with the plugin's own.
     *
     * @return array<string, array{class-string, class-string, ?class-string, ?class-string}>
     */
    public function resources(): array;

    /**
     * Translations of the package's translatable resources: name → [model, interface, form].
     *
     * @return array<string, array{class-string, class-string, class-string}>
     */
    public function translations(): array;

    /**
     * Sections whose nodes may hold an unresolved %env()% while other bundles are prepended: left
     * out of the configuration prepend() receives.
     *
     * @return list<string>
     */
    public function rawSections(): array;

    /**
     * Settings for other bundles, after the plugin's own.
     *
     * @param array<string, mixed> $config the processed configuration, without rawSections()
     */
    public function prepend(array $config, ContainerBuilder $container): void;

    /**
     * Loads the package's services, after the plugin's own.
     *
     * @param array<string, mixed> $config the processed configuration
     */
    public function load(array $config, ContainerBuilder $container): void;
}
