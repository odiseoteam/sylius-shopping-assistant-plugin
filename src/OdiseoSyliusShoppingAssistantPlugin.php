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

        // The agent's mapped superclasses; the resource bundle turns the configured model classes
        // into entities (config/doctrine/*.orm.xml).
        $container->addCompilerPass(DoctrineOrmMappingsPass::createXmlMappingDriver([
            $this->getPath() . '/config/doctrine' => 'Odiseo\\SyliusShoppingAssistantPlugin\\Entity',
        ]));

        $container->addCompilerPass(new RegisterDefaultAdaptersPass());
        // Low priority, so it runs after other bundles build the property_info extractor chain.
        $container->addCompilerPass(new RemoveDocblockTypeExtractorPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -1000);
    }
}
