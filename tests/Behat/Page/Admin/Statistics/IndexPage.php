<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Behat\Page\Admin\Statistics;

use FriendsOfBehat\PageObjectExtension\Page\SymfonyPage;

final class IndexPage extends SymfonyPage implements IndexPageInterface
{
    public function getRouteName(): string
    {
        return 'odiseo_shopping_assistant_admin_statistics';
    }

    public function getStatistic(string $label): string
    {
        foreach ($this->getDocument()->findAll('css', '.card-body') as $card) {
            if (trim((string) $card->find('css', '.subheader')?->getText()) === $label) {
                return trim((string) $card->find('css', '.h2')?->getText());
            }
        }

        throw new \RuntimeException(\sprintf('No "%s" statistic on the page.', $label));
    }
}
