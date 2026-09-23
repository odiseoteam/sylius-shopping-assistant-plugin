<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Menu;

use Sylius\Bundle\UiBundle\Menu\Event\MenuBuilderEvent;

/** Sección propia del agente, después de Ventas: agrupa lo que no es de la tienda sino del asistente. */
final class AdminMenuListener
{
    private const SECTION = 'shopping_assistant';

    private const AFTER = 'sales';

    public function addAdminMenuItems(MenuBuilderEvent $event): void
    {
        $menu = $event->getMenu();

        $section = $menu
            ->addChild(self::SECTION)
            ->setLabel('odiseo_sylius_shopping_assistant.menu.admin.header')
            ->setLabelAttribute('icon', 'tabler:message-chatbot')
            ->setExtra('always_open', true)
        ;

        $section
            ->addChild('statistics', ['route' => 'odiseo_sylius_shopping_assistant_admin_statistics'])
            ->setLabel('odiseo_sylius_shopping_assistant.menu.admin.statistics')
            ->setLabelAttribute('icon', 'tabler:chart-bar')
        ;

        $section
            ->addChild('conversations', ['route' => 'odiseo_sylius_shopping_assistant_admin_conversation_index', 'extras' => ['routes' => [
                ['route' => 'odiseo_sylius_shopping_assistant_admin_conversation_show'],
            ]]])
            ->setLabel('odiseo_sylius_shopping_assistant.menu.admin.conversations')
            ->setLabelAttribute('icon', 'tabler:messages')
        ;

        $order = array_keys($menu->getChildren());
        $after = array_search(self::AFTER, $order, true);
        if (false === $after) {
            return;
        }

        $order = array_values(array_diff($order, [self::SECTION]));
        array_splice($order, $after + 1, 0, [self::SECTION]);
        $menu->reorderChildren($order);
    }
}
