<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Behat\Page\Admin\Statistics;

use FriendsOfBehat\PageObjectExtension\Page\SymfonyPageInterface;

interface IndexPageInterface extends SymfonyPageInterface
{
    /** The figure of the card with that label, as shown. */
    public function getStatistic(string $label): string;
}
