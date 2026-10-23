<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Settings;

use Odiseo\AiConversationalAgentBundle\Budget\BudgetPolicy;
use Odiseo\AiConversationalAgentBundle\Budget\InMemorySpendLedger;
use Odiseo\AiConversationalAgentBundle\Config\AgentConfig;
use Odiseo\SyliusShoppingAssistantPlugin\Settings\SharedCapGate;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\Channel;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class SharedCapGateTest extends TestCase
{
    public function testTheMonthCapClosesTheGate(): void
    {
        $ledger = new InMemorySpendLedger();
        $config = new AgentConfig(dailyBudgetUsd: 100.0, monthlyBudgetUsd: 50.0);
        self::assertFalse($this->gate($ledger, $config, new ArrayAdapter())->isReached());

        $ledger->record('s1', new \DateTimeImmutable(), 60.0);

        self::assertTrue($this->gate($ledger, $config, new ArrayAdapter())->isReached());
    }

    public function testTheAnswerIsKeptForAMinute(): void
    {
        $ledger = new InMemorySpendLedger();
        $config = new AgentConfig(dailyBudgetUsd: 100.0, monthlyBudgetUsd: 50.0);
        $cache = new ArrayAdapter();
        self::assertFalse($this->gate($ledger, $config, $cache)->isReached());

        $ledger->record('s1', new \DateTimeImmutable(), 60.0);

        self::assertFalse($this->gate($ledger, $config, $cache)->isReached());
    }

    public function testASessionCapDoesNotCloseTheGate(): void
    {
        $ledger = new InMemorySpendLedger();
        $ledger->record('s1', new \DateTimeImmutable(), 1.0);

        self::assertFalse($this->gate($ledger, new AgentConfig(sessionBudgetUsd: 0.5, dailyBudgetUsd: 10.0), new ArrayAdapter())->isReached());
    }

    private function gate(InMemorySpendLedger $ledger, AgentConfig $config, CacheItemPoolInterface $cache): SharedCapGate
    {
        $channel = new Channel();
        $channel->setCode('WEB');
        $channels = $this->createStub(ChannelContextInterface::class);
        $channels->method('getChannel')->willReturn($channel);

        return new SharedCapGate(new BudgetPolicy($config, $ledger), $channels, $cache);
    }
}
