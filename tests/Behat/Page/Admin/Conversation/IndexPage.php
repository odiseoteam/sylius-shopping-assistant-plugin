<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Behat\Page\Admin\Conversation;

use Sylius\Behat\Page\Admin\Crud\IndexPage as BaseIndexPage;
use Webmozart\Assert\Assert;

final class IndexPage extends BaseIndexPage implements IndexPageInterface
{
    public function filterByStage(string $stage): void
    {
        $this->getElement('filter_stage')->selectOption($stage);
        $this->filter();
    }

    /**
     * Panther checks a box only through its name, and the bulk checkboxes have none: click it.
     *
     * @param array<string, string> $parameters
     */
    public function checkResourceOnPage(array $parameters): void
    {
        $row = $this->getTableAccessor()->getRowWithFields($this->getElement('table'), $parameters);
        $checkbox = $row->find('css', '.form-check-input');
        Assert::notNull($checkbox);

        if (!$checkbox->isChecked()) {
            $checkbox->click();
        }
    }

    /** The confirmation fades in: it is clicked once it can be. */
    public function bulkDelete(): void
    {
        $this->getElement('bulk_actions')->pressButton('Delete');
        $confirm = $this->getElement('bulk_delete_confirm_button');
        $this->getDocument()->waitFor(5, static fn (): bool => $confirm->isVisible());
        $confirm->click();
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
