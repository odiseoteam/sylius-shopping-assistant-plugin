<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Shipping;

use Odiseo\SyliusShoppingAssistantPlugin\Shipping\QuoteShipment;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\Channel;
use Sylius\Component\Core\Model\Order;
use Sylius\Component\Core\Model\OrderItem;
use Sylius\Component\Core\Model\OrderItemUnit;
use Sylius\Component\Core\Model\ProductVariant;

final class QuoteShipmentTest extends TestCase
{
    public function testItMirrorsTheCartWithoutTouchingIt(): void
    {
        $channel = new Channel();
        $channel->setCode('WEB');
        $cart = new Order();
        $cart->setChannel($channel);
        $cart->setCurrencyCode('ARS');

        $variant = new ProductVariant();
        $variant->setWeight(1.5);
        $variant->setWidth(10.0);
        $variant->setHeight(10.0);
        $variant->setDepth(10.0);
        $item = new OrderItem();
        $item->setVariant($variant);
        $item->setUnitPrice(2500);
        new OrderItemUnit($item);
        new OrderItemUnit($item);
        $cart->addItem($item);

        $shipment = new QuoteShipment($cart, 'AR', '1425');

        $order = $shipment->getOrder();
        self::assertNotNull($order);
        self::assertSame('WEB', $order->getChannel()?->getCode());
        $address = $order->getShippingAddress();
        self::assertNotNull($address);
        self::assertSame('AR', $address->getCountryCode());
        self::assertSame('1425', $address->getPostcode());
        self::assertSame(2, $shipment->getShippingUnitCount());
        self::assertSame(5000, $shipment->getShippingUnitTotal());
        self::assertSame(3.0, $shipment->getShippingWeight());
        self::assertSame(2000.0, $shipment->getShippingVolume());
        self::assertCount(1, $shipment->getShippables());

        self::assertCount(0, $cart->getShipments(), 'the real cart gets no shipment');
        self::assertNull($cart->getShippingAddress());
    }
}
