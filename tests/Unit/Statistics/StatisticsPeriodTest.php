<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Statistics;

use Odiseo\SyliusShoppingAssistantPlugin\Statistics\StatisticsPeriod;
use PHPUnit\Framework\TestCase;

/** Whole days with `to` included; anything invalid falls back to the last 30 days. */
final class StatisticsPeriodTest extends TestCase
{
    private \DateTimeImmutable $today;

    protected function setUp(): void
    {
        $this->today = new \DateTimeImmutable('2026-09-23 15:40');
    }

    public function testTheDefaultIsTheLast30DaysIncludingToday(): void
    {
        $period = StatisticsPeriod::fromQuery(null, null, null, $this->today);

        self::assertSame(['2026-08-25', '2026-09-23', '30d'], $this->dump($period));
        self::assertSame('2026-09-24 00:00', $period->end()->format('Y-m-d H:i'));
    }

    public function testThePresets(): void
    {
        self::assertSame(['2026-09-17', '2026-09-23', '7d'], $this->dump(StatisticsPeriod::fromQuery('7d', null, null, $this->today)));
        self::assertSame(['2026-09-01', '2026-09-23', 'this_month'], $this->dump(StatisticsPeriod::fromQuery('this_month', null, null, $this->today)));
        self::assertSame(['2026-08-01', '2026-08-31', 'last_month'], $this->dump(StatisticsPeriod::fromQuery('last_month', null, null, $this->today)));
    }

    public function testAValidRangeWinsOverThePreset(): void
    {
        self::assertSame(['2026-09-01', '2026-09-10', null], $this->dump(StatisticsPeriod::fromQuery('7d', '2026-09-01', '2026-09-10', $this->today)));
    }

    public function testAnInvalidRangeFallsBackToThePreset(): void
    {
        self::assertSame(['2026-09-17', '2026-09-23', '7d'], $this->dump(StatisticsPeriod::fromQuery('7d', '2026-09-10', '2026-09-01', $this->today)));
        self::assertSame('30d', StatisticsPeriod::fromQuery('nope', 'yesterday', null, $this->today)->preset);
    }

    public function testThePeriodRebuildsItsQuery(): void
    {
        self::assertSame(['period' => '7d'], StatisticsPeriod::fromQuery('7d', null, null, $this->today)->toQuery());
        self::assertSame(['from' => '2026-09-01', 'to' => '2026-09-10'], StatisticsPeriod::fromQuery(null, '2026-09-01', '2026-09-10', $this->today)->toQuery());
    }

    /** @return array{string, string, ?string} */
    private function dump(StatisticsPeriod $period): array
    {
        return [$period->from->format('Y-m-d'), $period->to->format('Y-m-d'), $period->preset];
    }
}
