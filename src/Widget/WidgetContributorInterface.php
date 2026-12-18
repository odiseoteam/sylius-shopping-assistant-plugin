<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Widget;

/**
 * What a package adds to the shop's widget: Stimulus controllers on the widget's element, the
 * texts they need and the values they read. Services implementing it are tagged
 * `odiseo_shopping_assistant.widget_contributor` when autoconfigured.
 */
interface WidgetContributorInterface
{
    /**
     * Stimulus controller identifiers, added to the widget's data-controller. A controller reads
     * the widget through its events (agent-chat:connect, agent-chat:card).
     *
     * @return list<string>
     */
    public function controllers(): array;

    /**
     * Keys under `odiseo_shopping_assistant.shop.` the widget passes to the browser translated.
     * A key without a translation is left out.
     *
     * @return list<string>
     */
    public function translationKeys(): array;

    /**
     * Values for the package's controllers, under the widget's `extensions` value.
     *
     * @return array<string, mixed>
     */
    public function values(): array;
}
