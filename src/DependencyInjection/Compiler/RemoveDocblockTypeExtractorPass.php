<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Compiler;

use Odiseo\SyliusShoppingAssistantPlugin\PropertyInfo\InertDocblockExtractor;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Desactiva el extractor de tipos por docblock que este plugin enciende sin querer y que no puede
 * parsear una dependencia del propio Sylius.
 *
 * FrameworkBundle registra `property_info.phpstan_extractor` solo si están instalados
 * `phpstan/phpdoc-parser` Y `phpdocumentor/type-resolver`. Sylius ya trae el primero; el segundo
 * llega con `symfony/ai-platform`, que odiseoteam/ai-conversational-agent-bundle necesita para el adaptador de
 * Anthropic. O sea que instalar el plugin enciende por primera vez un extractor que en un Sylius
 * pelado nunca existió.
 *
 * Una vez encendido, el PropertyInfoLoader del validador lo corre sobre cada clase cuyos metadatos
 * carga, incluida Gedmo\Loggable\Entity\MappedSuperclass\AbstractLogEntry, cuyo docblock declara
 * `@template T of Loggable|object`. symfony/type-info rechaza esa unión — "Cannot create union with
 * both 'object' and class type" — y la falla aparece lejos de su causa: como las rutas de API
 * Platform que no cargan, lo que voltea `cache:clear` y todos los requests.
 *
 * Reemplazar el extractor devuelve el contenedor al estado que la tienda tenía antes de instalar
 * el plugin: ninguno de los dos extractores de docblock existía, así que nada que antes funcionara
 * pierde información de tipos. El agente no se ve afectado: sus esquemas de tools son JSON Schema
 * escrito a mano, no reflexión sobre docblocks.
 *
 * Es un parche a dos bugs ajenos: el `@template` de gedmo está mal escrito, y discutiblemente
 * TypeContextFactory::collectTemplates() no debería reventar por un `@template` que no puede
 * parsear. Cuando cualquiera de los dos se arregle upstream, esto se puede borrar.
 */
final class RemoveDocblockTypeExtractorPass implements CompilerPassInterface
{
    /**
     * Hacen falta las dos: API Platform no reusa el extractor de FrameworkBundle, registra el suyo
     * y lo cablea a la cadena que alimenta sus metadata factories.
     */
    private const EXTRACTORS = [
        'property_info.phpstan_extractor',
        'api_platform.property_info.phpstan_extractor',
    ];

    /**
     * Se cambia la clase detrás del id en vez de destaguear o borrar el servicio.
     *
     * Destaguear no sirve: para cuando corre un compiler pass, la cadena de extractores ya es una
     * lista explícita de referencias, así que limpiar el tag cambia el listado de tags y nada más.
     * Borrar el servicio rompe la compilación, porque la referencia explícita queda colgada. Y
     * filtrar las referencias del IteratorArgument tampoco alcanza, porque varios bundles rearman
     * esa lista después. Reemplazar la clase deja a todos con un servicio válido que no dice nada.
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
