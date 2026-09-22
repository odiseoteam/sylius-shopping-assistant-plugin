<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin;

use Doctrine\Bundle\DoctrineBundle\DependencyInjection\Compiler\DoctrineOrmMappingsPass;
use Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Compiler\RegisterDefaultAdaptersPass;
use Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Compiler\RemoveDocblockTypeExtractorPass;
use Sylius\Bundle\CoreBundle\Application\SyliusPluginTrait;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class OdiseoSyliusShoppingAssistantPlugin extends Bundle
{
    use SyliusPluginTrait;

    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // Las entidades del agente: mapped superclasses que el resource bundle vuelve entidades
        // para la clase de modelo configurada (config/doctrine/*.orm.xml).
        $container->addCompilerPass(DoctrineOrmMappingsPass::createXmlMappingDriver([
            $this->getPath().'/config/doctrine' => 'Odiseo\\SyliusShoppingAssistantPlugin\\Entity',
        ]));

        $container->addCompilerPass(new RegisterDefaultAdaptersPass());
        // Prioridad baja para correr después de que los demás bundles armen la cadena de
        // extractores de property_info.
        $container->addCompilerPass(new RemoveDocblockTypeExtractorPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -1000);
    }
}
