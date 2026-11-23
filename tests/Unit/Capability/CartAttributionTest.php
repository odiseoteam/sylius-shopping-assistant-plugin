<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Capability;

use Odiseo\AiConversationalAgentBundle\Capability\ToolContext;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CartCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CatalogCapability;
use PHPUnit\Framework\TestCase;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\ShoppingAssistantBuilder;

/** Which cart writes credit the conversation with units, and how many. */
final class CartAttributionTest extends TestCase
{
    public function testAnAddCreditsTheUnitsItAdded(): void
    {
        [$builder, $context] = $this->withSeenVariant();

        $builder->executor->execute(CartCapability::ADD, ['product_id' => '6VAL24_GOLD', 'quantity' => 2], $context);

        self::assertSame(['s-1'], $builder->store->attributed);
        self::assertSame([['s-1', '6VAL24_GOLD', 2]], $builder->store->attributedItems);
    }

    public function testAnAddOnALineAlreadyInTheCartCreditsOnlyTheExtraUnits(): void
    {
        [$builder, $context] = $this->withSeenVariant();
        $builder->store->cartLines['6VAL24_GOLD'] = 2;

        $builder->executor->execute(CartCapability::ADD, ['product_id' => '6VAL24_GOLD', 'quantity' => 1], $context);

        self::assertSame([['s-1', '6VAL24_GOLD', 1]], $builder->store->attributedItems);
    }

    public function testRaisingTheQuantityCreditsTheDifference(): void
    {
        [$builder, $context] = $this->withSeenVariant();
        $builder->store->cartLines['6VAL24_GOLD'] = 1;

        $builder->executor->execute(CartCapability::UPDATE, ['product_id' => '6VAL24_GOLD', 'quantity' => 3], $context);

        self::assertSame([['s-1', '6VAL24_GOLD', 2]], $builder->store->attributedItems);
    }

    public function testLoweringTheQuantityOrRemovingCreditsNothing(): void
    {
        [$builder, $context] = $this->withSeenVariant();
        $builder->store->cartLines['6VAL24_GOLD'] = 3;

        $builder->executor->execute(CartCapability::UPDATE, ['product_id' => '6VAL24_GOLD', 'quantity' => 2], $context);
        $builder->executor->execute(CartCapability::REMOVE, ['product_id' => '6VAL24_GOLD'], $context);

        self::assertSame([], $builder->store->attributedItems);
        self::assertSame([], $builder->store->attributed);
    }

    public function testAHeldAddCreditsNothing(): void
    {
        $builder = new ShoppingAssistantBuilder();

        $builder->executor->execute(CartCapability::ADD, ['product_id' => 'TRAIN01'], $builder->context(new TurnState()));

        self::assertSame([], $builder->store->attributedItems);
    }

    /** @return array{ShoppingAssistantBuilder, ToolContext} */
    private function withSeenVariant(): array
    {
        $builder = new ShoppingAssistantBuilder();
        $context = $builder->context(new TurnState());
        $builder->executor->execute(CatalogCapability::DETAILS, ['product_id' => '6VAL24'], $context);

        return [$builder, $context];
    }
}
