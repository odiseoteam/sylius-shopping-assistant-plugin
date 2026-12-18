<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Hook\AfterScenario;
use Doctrine\ORM\EntityManagerInterface;
use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\SpendEntryInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Component\Cache\Adapter\AdapterInterface;

/** What the assistant already spent. The widget reads the shared caps through a cache, cleared here. */
final class SpendContext implements Context
{
    /** @param FactoryInterface<SpendEntryInterface> $spendEntryFactory */
    public function __construct(
        private readonly FactoryInterface $spendEntryFactory,
        private readonly EntityManagerInterface $entityManager,
        private readonly AdapterInterface $cache,
        private readonly float $dailyBudgetUsd,
    ) {
    }

    /**
     * @Given the assistant already spent today's cap
     */
    public function theAssistantAlreadySpentTodaysCap(): void
    {
        $entry = $this->spendEntryFactory->createNew();
        $entry->setSessionId(bin2hex(random_bytes(16)));
        $entry->setSpentOn(new \DateTimeImmutable('today'));
        $entry->setUsd($this->dailyBudgetUsd);
        $this->entityManager->persist($entry);
        $this->entityManager->flush();
        $this->cache->clear('odiseo_shopping_assistant.shared_cap.');
    }

    #[AfterScenario]
    public function forgetTheCaps(): void
    {
        $this->cache->clear('odiseo_shopping_assistant.shared_cap.');
    }
}
