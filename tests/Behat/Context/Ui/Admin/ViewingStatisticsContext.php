<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Behat\Context\Ui\Admin;

use Behat\Behat\Context\Context;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Behat\Page\Admin\Statistics\IndexPageInterface;
use Webmozart\Assert\Assert;

final class ViewingStatisticsContext implements Context
{
    public function __construct(private readonly IndexPageInterface $statisticsPage)
    {
    }

    /**
     * @When I view the assistant's statistics
     */
    public function iViewTheAssistantsStatistics(): void
    {
        $this->statisticsPage->open();
    }

    /**
     * @Then the :label statistic should be :value
     */
    public function theStatisticShouldBe(string $label, string $value): void
    {
        Assert::same($this->statisticsPage->getStatistic($label), $value);
    }
}
