<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\SyliusShoppingAssistantPlugin\Catalog\ProductLookup;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/** The model names an attribute as the product page does; the index needs its code. */
final class AttributeCodeTest extends IntegrationTestCase
{
    public function testANameResolvesToItsCodeIgnoringCaseAndPunctuation(): void
    {
        $lookup = $this->lookup();

        self::assertSame('t_shirt_brand', $lookup->attributeCode('T-shirt brand'));
        self::assertSame('t_shirt_brand', $lookup->attributeCode('t shirt BRAND'));
    }

    public function testACodeResolvesToItself(): void
    {
        self::assertSame('t_shirt_brand', $this->lookup()->attributeCode('t_shirt_brand'));
    }

    public function testAnUnknownNameResolvesToNothing(): void
    {
        self::assertNull($this->lookup()->attributeCode('Fullness'));
    }

    private function lookup(): ProductLookup
    {
        // The lookup reads the shop's locale, which comes from the request.
        /** @var RequestStack $requests */
        $requests = static::getContainer()->get('request_stack');
        $requests->push(Request::create('/en_US/'));
        /** @var ProductLookup $lookup */
        $lookup = static::getContainer()->get('odiseo_shopping_assistant.catalog.product_lookup');

        return $lookup;
    }
}
