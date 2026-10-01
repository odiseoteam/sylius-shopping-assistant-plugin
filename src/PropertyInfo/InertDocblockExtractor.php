<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\PropertyInfo;

use Symfony\Component\PropertyInfo\Extractor\ConstructorArgumentTypeExtractorInterface;
use Symfony\Component\PropertyInfo\PropertyDescriptionExtractorInterface;
use Symfony\Component\PropertyInfo\PropertyTypeExtractorInterface;

/**
 * Stands in for Symfony's PhpStanExtractor and answers "unknown" to everything.
 *
 * It implements the same three interfaces, so anything holding `property_info.phpstan_extractor`
 * keeps working and falls through to the next extractor, as before it was registered.
 *
 * @see \Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Compiler\RemoveDocblockTypeExtractorPass
 */
final class InertDocblockExtractor implements PropertyDescriptionExtractorInterface, PropertyTypeExtractorInterface, ConstructorArgumentTypeExtractorInterface
{
    /** @param array<string, mixed> $context */
    public function getShortDescription(string $class, string $property, array $context = []): ?string
    {
        return null;
    }

    /** @param array<string, mixed> $context */
    public function getLongDescription(string $class, string $property, array $context = []): ?string
    {
        return null;
    }

    /** @param array<string, mixed> $context */
    public function getTypes(string $class, string $property, array $context = []): ?array
    {
        return null;
    }

    /** @param array<string, mixed> $context */
    public function getType(string $class, string $property, array $context = []): null
    {
        return null;
    }

    public function getTypesFromConstructor(string $class, string $property): ?array
    {
        return null;
    }

    public function getTypeFromConstructor(string $class, string $property): null
    {
        return null;
    }
}
