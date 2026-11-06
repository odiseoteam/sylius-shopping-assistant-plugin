<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Model;

use Odiseo\SyliusShoppingAssistantPlugin\Model\CartLine;
use PHPUnit\Framework\TestCase;

final class CartLineTest extends TestCase
{
    public function testAnAddGoesByTheVariantCode(): void
    {
        $line = new CartLine('TREE', 'Tree', 100.0, 3, 300.0, variantCode: 'TREE_GREEN');

        self::assertSame(
            ['product_id' => 'TREE_GREEN', 'title' => 'Tree', 'price' => 100.0, 'quantity' => 2],
            $line->added(2),
        );
    }

    public function testTheVariantCodeStaysOutOfWhatTheModelReads(): void
    {
        $line = new CartLine('TREE', 'Tree', 100.0, 1, 100.0, variantCode: 'TREE_GREEN');

        self::assertArrayNotHasKey('variant_code', $line->toArray());
    }
}
