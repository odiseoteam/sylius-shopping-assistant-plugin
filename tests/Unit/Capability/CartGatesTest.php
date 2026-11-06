<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Capability;

use Odiseo\AiConversationalAgentBundle\Gate\ProvenanceGate;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\AiConversationalAgentBundle\Streaming\EventType;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CartCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CatalogCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\OrdersCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\Presentation\ProductsComponent;
use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;
use PHPUnit\Framework\TestCase;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\Dig;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\ShoppingAssistantBuilder;

/** Cart gates, in the order they stop a write: provenance, options, caps. */
final class CartGatesTest extends TestCase
{
    public function testAnIdTheSessionNeverSawIsHeldByProvenance(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $state = new TurnState();

        $outcome = $builder->executor->execute(CartCapability::ADD, ['product_id' => 'TRAIN01'], $builder->context($state));

        self::assertSame(ProvenanceGate::NAME, $outcome->blocked);
        self::assertStringContainsString('get_product_details', $outcome->resultText);
        self::assertSame([], $builder->store->cartLines, 'nothing was written');
    }

    public function testAFamilyWithOptionsIsHeldAndPointedAtItsVariants(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $state = new TurnState();
        $context = $builder->context($state);

        $builder->executor->execute(CatalogCapability::SEARCH, ['query' => 'bauble'], $context);
        $outcome = $builder->executor->execute(CartCapability::ADD, ['product_id' => '6VAL24'], $context);

        self::assertSame(CartCapability::OPTIONS_GATE, $outcome->blocked);
        self::assertStringContainsString('Color', $outcome->resultText);
        self::assertSame([], $builder->store->cartLines);
    }

    public function testASeenVariantIsAddedAndTheCartEventGoesToTheHost(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $state = new TurnState();
        $context = $builder->context($state);

        $builder->executor->execute(CatalogCapability::DETAILS, ['product_id' => '6VAL24'], $context);
        self::assertTrue($state->hasSeen('6VAL24_GOLD'), 'the variants enter provenance with the family');

        $outcome = $builder->executor->execute(CartCapability::ADD, ['product_id' => '6VAL24_GOLD', 'quantity' => 2], $context);

        self::assertFalse($outcome->refused());
        self::assertStringContainsString('Added 6VAL24_GOLD x2', $outcome->resultText);
        self::assertSame(['6VAL24_GOLD' => 2], $builder->store->cartLines);
        self::assertSame(EventType::StateUpdate, $outcome->events[0]->type);
        self::assertSame('cart', $outcome->events[0]->data['key']);

        $cart = $outcome->events[0]->data['value'];
        self::assertIsArray($cart);
        $added = $cart['added'] ?? null;
        self::assertIsArray($added);
        self::assertSame('6VAL24_GOLD', $added['product_id']);
        self::assertSame(2, $added['quantity']);
    }

    public function testAnOutOfStockVariantIsReportedWithItsInStockSiblings(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $state = new TurnState();
        $context = $builder->context($state);

        $builder->executor->execute(CatalogCapability::DETAILS, ['product_id' => '6VAL24'], $context);
        $outcome = $builder->executor->execute(CartCapability::ADD, ['product_id' => '6VAL24_SILVER'], $context);

        self::assertTrue($outcome->isError);
        self::assertStringStartsWith('Nothing was added:', $outcome->resultText);
        self::assertStringContainsString('6VAL24_GOLD', $outcome->resultText);
        self::assertSame([], $builder->store->cartLines);
    }

    public function testTheQuantityIsCappedAtThePerItemLimit(): void
    {
        $builder = new ShoppingAssistantBuilder(shopConfig: new ShoppingAssistantConfig(maxQuantityPerItem: 3));
        $state = new TurnState();
        $context = $builder->context($state);

        $builder->executor->execute(CatalogCapability::SEARCH, ['query' => 'train'], $context);
        $outcome = $builder->executor->execute(CartCapability::ADD, ['product_id' => 'TRAIN01', 'quantity' => 9], $context);

        self::assertStringContainsString('capped at the per-item limit of 3', $outcome->resultText);
        self::assertSame(['TRAIN01' => 3], $builder->store->cartLines);

        $again = $builder->executor->execute(CartCapability::ADD, ['product_id' => 'TRAIN01'], $context);
        self::assertTrue($again->isError);
        self::assertStringContainsString('already at the per-item limit', $again->resultText);
    }

    public function testALineAlreadyInTheCartCanBeUpdatedWithoutProvenance(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $builder->store->cartLines = ['TRAIN01' => 1];
        $context = $builder->context(new TurnState());

        $outcome = $builder->executor->execute(CartCapability::UPDATE, ['product_id' => 'TRAIN01', 'quantity' => 2], $context);

        self::assertFalse($outcome->refused());
        self::assertSame(['TRAIN01' => 2], $builder->store->cartLines);
    }

    public function testACardOnlyShowsProductsTheSessionRetrieved(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $state = new TurnState();
        $context = $builder->context($state);

        $builder->executor->execute(CatalogCapability::SEARCH, ['query' => 'train'], $context);
        $outcome = $builder->executor->execute(ProductsComponent::TOOL, [
            'picks' => [['product_id' => 'TRAIN01', 'reason' => 'wooden'], ['product_id' => 'MADEUP']],
        ], $context);

        self::assertFalse($outcome->refused());
        $payload = Dig::array($outcome->events[0]->data, 'payload');
        self::assertCount(1, Dig::array($payload, 'picks'));
        self::assertSame(12500.0, Dig::value($payload, 'picks', 0, 'price'), 'the price is the canonical one from the session');
        self::assertStringContainsString('MADEUP was left off the card', $outcome->resultText);

        $empty = $builder->executor->execute(ProductsComponent::TOOL, ['picks' => [['product_id' => 'NADA']]], $context);
        self::assertSame(ProvenanceGate::NAME, $empty->blocked, 'a card with nothing on it is never rendered');
    }

    public function testOrderHistoryOnAGuestSessionAsksForSignIn(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $context = $builder->context(new TurnState());

        $outcome = $builder->executor->execute(OrdersCapability::LIST, [], $context);

        self::assertTrue($outcome->isError);
        self::assertStringContainsString('sign in', $outcome->resultText);
    }

    public function testOrderItemsCountAsProvenanceForAReorder(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $builder->store->guest = false;
        $state = new TurnState();
        $context = $builder->context($state);

        $builder->executor->execute(OrdersCapability::LIST, [], $context);
        self::assertTrue($state->hasSeen('TRAIN01'));

        $outcome = $builder->executor->execute(CartCapability::ADD, ['product_id' => 'TRAIN01'], $context);
        self::assertFalse($outcome->refused());
    }
}
