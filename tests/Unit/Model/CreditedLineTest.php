<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Model;

use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentOrderItem;
use Odiseo\SyliusShoppingAssistantPlugin\Model\CreditedLine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\OrderItem;
use Sylius\Component\Core\Model\OrderItemUnit;

final class CreditedLineTest extends TestCase
{
    /** @return iterable<string, array{int, int, int, int, int}> units, quantity, line total, credited units, credited total */
    public static function lines(): iterable
    {
        yield 'every unit' => [3, 3, 30000, 3, 30000];
        yield 'some of the units' => [1, 3, 30000, 1, 10000];
        yield 'the customer took units out' => [5, 2, 20000, 2, 20000];
        yield 'a discount spread over the units' => [1, 2, 17999, 1, 9000];
        yield 'an empty line' => [2, 0, 0, 0, 0];
        yield 'no units' => [0, 4, 40000, 0, 0];
    }

    #[DataProvider('lines')]
    public function testTheCreditFollowsWhatIsStillInTheLine(int $units, int $quantity, int $lineTotal, int $creditedUnits, int $creditedTotal): void
    {
        self::assertSame($creditedUnits, CreditedLine::units($units, $quantity));
        self::assertSame($creditedTotal, CreditedLine::total($units, $quantity, $lineTotal));
    }

    public function testTheEntityReadsTheLineAsItIsNow(): void
    {
        $item = new OrderItem();
        $item->setUnitPrice(2500);
        new OrderItemUnit($item);
        new OrderItemUnit($item);
        new OrderItemUnit($item);

        $attributed = new AgentOrderItem();
        $attributed->setOrderItem($item);
        $attributed->setUnits(2);
        self::assertSame(2, $attributed->creditedUnits());
        self::assertSame(5000, $attributed->creditedTotal());

        $item->removeUnit($item->getUnits()->first() ?: throw new \LogicException());
        $item->removeUnit($item->getUnits()->first() ?: throw new \LogicException());
        self::assertSame(1, $attributed->creditedUnits(), 'the customer lowered the quantity');
        self::assertSame(2500, $attributed->creditedTotal());
    }

    public function testWithoutALineThereIsNothingToCredit(): void
    {
        $attributed = new AgentOrderItem();
        $attributed->setUnits(3);

        self::assertSame(0, $attributed->creditedUnits());
        self::assertSame(0, $attributed->creditedTotal());
    }
}
