<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Capability;

use Odiseo\AiConversationalAgentBundle\Gate\ProvenanceGate;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\AiConversationalAgentBundle\Streaming\EventType;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CartCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CatalogCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\OrdersCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\PresentationCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\ShoppingAssistantConfig;
use PHPUnit\Framework\TestCase;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\ShoppingAssistantBuilder;

/** Cart gates, in the order they stop a write: provenance, options, caps. */
final class CartGatesTest extends TestCase
{
    public function testAnIdTheSessionNeverSawIsHeldByProvenance(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $state = new TurnState();

        $outcome = $builder->executor->execute(CartCapability::ADD, ['product_id' => 'TREN01'], $builder->context($state));

        self::assertSame(ProvenanceGate::NAME, $outcome->blocked);
        self::assertStringContainsString('get_product_details', $outcome->resultText);
        self::assertSame([], $builder->store->cartLines, 'nothing was written');
    }

    public function testAFamilyWithOptionsIsHeldAndPointedAtItsVariants(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $state = new TurnState();
        $context = $builder->context($state);

        $builder->executor->execute(CatalogCapability::SEARCH, ['query' => 'bochas'], $context);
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
        self::assertTrue($state->hasSeen('6VAL24_ORO'), 'the variants enter provenance with the family');

        $outcome = $builder->executor->execute(CartCapability::ADD, ['product_id' => '6VAL24_ORO', 'quantity' => 2], $context);

        self::assertFalse($outcome->refused());
        self::assertStringContainsString('Added 6VAL24_ORO x2', $outcome->resultText);
        self::assertSame(['6VAL24_ORO' => 2], $builder->store->cartLines);
        self::assertSame(EventType::StateUpdate, $outcome->events[0]->type);
        self::assertSame('cart', $outcome->events[0]->data['key']);
    }

    public function testAnOutOfStockVariantIsReportedWithItsInStockSiblings(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $state = new TurnState();
        $context = $builder->context($state);

        $builder->executor->execute(CatalogCapability::DETAILS, ['product_id' => '6VAL24'], $context);
        $outcome = $builder->executor->execute(CartCapability::ADD, ['product_id' => '6VAL24_PLATA'], $context);

        self::assertTrue($outcome->isError);
        self::assertStringStartsWith('Nothing was added:', $outcome->resultText);
        self::assertStringContainsString('6VAL24_ORO', $outcome->resultText);
        self::assertSame([], $builder->store->cartLines);
    }

    public function testTheQuantityIsCappedAtThePerItemLimit(): void
    {
        $builder = new ShoppingAssistantBuilder(shopConfig: new ShoppingAssistantConfig(maxQuantityPerItem: 3));
        $state = new TurnState();
        $context = $builder->context($state);

        $builder->executor->execute(CatalogCapability::SEARCH, ['query' => 'tren'], $context);
        $outcome = $builder->executor->execute(CartCapability::ADD, ['product_id' => 'TREN01', 'quantity' => 9], $context);

        self::assertStringContainsString('capped at the per-item limit of 3', $outcome->resultText);
        self::assertSame(['TREN01' => 3], $builder->store->cartLines);

        $again = $builder->executor->execute(CartCapability::ADD, ['product_id' => 'TREN01'], $context);
        self::assertTrue($again->isError);
        self::assertStringContainsString('already at the per-item limit', $again->resultText);
    }

    public function testALineAlreadyInTheCartCanBeUpdatedWithoutProvenance(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $builder->store->cartLines = ['TREN01' => 1];
        $context = $builder->context(new TurnState());

        $outcome = $builder->executor->execute(CartCapability::UPDATE, ['product_id' => 'TREN01', 'quantity' => 2], $context);

        self::assertFalse($outcome->refused());
        self::assertSame(['TREN01' => 2], $builder->store->cartLines);
    }

    public function testACardOnlyShowsProductsTheSessionRetrieved(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $state = new TurnState();
        $context = $builder->context($state);

        $builder->executor->execute(CatalogCapability::SEARCH, ['query' => 'tren'], $context);
        $outcome = $builder->executor->execute(PresentationCapability::PRODUCTS, [
            'picks' => [['product_id' => 'TREN01', 'reason' => 'madera'], ['product_id' => 'INVENTADO']],
        ], $context);

        self::assertFalse($outcome->refused());
        $payload = $outcome->events[0]->data['payload'];
        self::assertCount(1, $payload['picks']);
        self::assertSame(12500.0, $payload['picks'][0]['price'], 'the price is the canonical one from the session');
        self::assertStringContainsString('INVENTADO was left off the card', $outcome->resultText);

        $empty = $builder->executor->execute(PresentationCapability::PRODUCTS, ['picks' => [['product_id' => 'NADA']]], $context);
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
        self::assertTrue($state->hasSeen('TREN01'));

        $outcome = $builder->executor->execute(CartCapability::ADD, ['product_id' => 'TREN01'], $context);
        self::assertFalse($outcome->refused());
    }
}
