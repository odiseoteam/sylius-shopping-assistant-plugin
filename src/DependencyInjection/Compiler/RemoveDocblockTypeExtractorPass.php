<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Compiler;

use Odiseo\SyliusShoppingAssistantPlugin\PropertyInfo\InertDocblockExtractor;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Disables the docblock type extractor this plugin turns on by accident, which can't parse a
 * Sylius dependency.
 *
 * FrameworkBundle registers `property_info.phpstan_extractor` only when both
 * `phpstan/phpdoc-parser` and `phpdocumentor/type-resolver` are installed. Sylius ships the
 * first; the second comes with `symfony/ai-platform`, which the bundle needs for Anthropic.
 *
 * Once on, the validator runs it on every class it loads, including Gedmo's AbstractLogEntry,
 * whose `@template T of Loggable|object` symfony/type-info rejects ("Cannot create union with
 * both 'object' and class type"). API Platform routes then fail to load, which breaks
 * `cache:clear` and every request.
 *
 * Replacing the extractor restores the container a plain Sylius has, so nothing loses type
 * info. The agent is unaffected: its tool schemas are hand-written JSON Schema.
 *
 * Remove once gedmo fixes its `@template` or TypeContextFactory::collectTemplates() stops
 * failing on it.
 */
final class RemoveDocblockTypeExtractorPass implements CompilerPassInterface
{
    /**
     * Both are needed: API Platform registers its own extractor for its metadata factories.
     */
    private const EXTRACTORS = [
        'property_info.phpstan_extractor',
        'api_platform.property_info.phpstan_extractor',
    ];

    /**
     * Swaps the class behind the id instead of untagging or removing the service.
     *
     * Untagging does nothing: by now the extractor chain is an explicit list of references.
     * Removing breaks compilation on the dangling reference, and several bundles rebuild the
     * IteratorArgument later. A replaced class leaves a valid service that returns nothing.
     */
    public function process(ContainerBuilder $container): void
    {
        foreach (self::EXTRACTORS as $serviceId) {
            if (!$container->hasDefinition($serviceId)) {
                continue;
            }

            $container->getDefinition($serviceId)
                ->setClass(InertDocblockExtractor::class)
                ->setArguments([])
            ;
        }
    }
}
