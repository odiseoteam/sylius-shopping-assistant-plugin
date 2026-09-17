<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\PropertyInfo;

use Symfony\Component\PropertyInfo\Extractor\ConstructorArgumentTypeExtractorInterface;
use Symfony\Component\PropertyInfo\PropertyDescriptionExtractorInterface;
use Symfony\Component\PropertyInfo\PropertyTypeExtractorInterface;
use Symfony\Component\TypeInfo\Type;

/**
 * Ocupa el lugar del PhpStanExtractor de Symfony respondiendo "no sé nada" a todo.
 *
 * Implementa las mismas tres interfaces que el extractor que reemplaza, así cualquier consumidor
 * que ya tenga la referencia a `property_info.phpstan_extractor` sigue funcionando y simplemente
 * cae al siguiente extractor de la cadena, que es lo que pasaba antes de que estuviera registrado.
 *
 * @see \Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Compiler\RemoveDocblockTypeExtractorPass
 */
final class InertDocblockExtractor implements PropertyDescriptionExtractorInterface, PropertyTypeExtractorInterface, ConstructorArgumentTypeExtractorInterface
{
    public function getShortDescription(string $class, string $property, array $context = []): ?string
    {
        return null;
    }

    public function getLongDescription(string $class, string $property, array $context = []): ?string
    {
        return null;
    }

    /** @return null */
    public function getTypes(string $class, string $property, array $context = []): ?array
    {
        return null;
    }

    public function getType(string $class, string $property, array $context = []): ?Type
    {
        return null;
    }

    /** @return null */
    public function getTypesFromConstructor(string $class, string $property): ?array
    {
        return null;
    }

    public function getTypeFromConstructor(string $class, string $property): ?Type
    {
        return null;
    }
}
