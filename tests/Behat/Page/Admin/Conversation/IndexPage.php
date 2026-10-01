<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Behat\Page\Admin\Conversation;

use Sylius\Behat\Page\Admin\Crud\IndexPage as BaseIndexPage;

final class IndexPage extends BaseIndexPage implements IndexPageInterface
{
    public function filterByStage(string $stage): void
    {
        $this->getElement('filter_stage')->selectOption($stage);
        $this->filter();
    }

    public function hasMenuItem(string $label): bool
    {
        return str_contains($this->getElement('menu')->getText(), $label);
    }

    /** @return array<mixed> */
    protected function getDefinedElements(): array
    {
        return array_merge(parent::getDefinedElements(), [
            'filter_stage' => '#criteria_stage',
            'menu' => 'aside',
        ]);
    }
}
