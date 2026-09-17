<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Sylius\Component\Core\Model\Address;
use Sylius\Component\Core\Model\Order;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\Shipment;
use Sylius\Component\Shipping\Model\ShippableInterface;

/**
 * Un envío hipotético para cotizar el carrito a un código postal que el comprador dijo pero
 * no cargó: mismo canal, mismos ítems, y una dirección con sólo país y código postal. No se
 * persiste ni toca el carrito real, por eso las magnitudes (peso, volumen, unidades, total)
 * se derivan de los ítems del carrito en vez de mover sus unidades de envío.
 */
final class QuoteShipment extends Shipment
{
    private OrderInterface $cart;

    public function __construct(OrderInterface $cart, ?string $countryCode, ?string $postalCode)
    {
        parent::__construct();
        $this->cart = $cart;

        $address = new Address();
        $address->setCountryCode($countryCode);
        $address->setPostcode($postalCode);

        $order = new Order();
        $order->setChannel($cart->getChannel());
        $order->setCurrencyCode($cart->getCurrencyCode());
        if (null !== $cart->getLocaleCode()) {
            $order->setLocaleCode($cart->getLocaleCode());
        }
        $order->setCustomer($cart->getCustomer());
        $order->setShippingAddress($address);
        $order->addShipment($this);
    }

    public function getShippables(): Collection
    {
        /** @var array<int, ShippableInterface> $shippables */
        $shippables = [];
        foreach ($this->variants() as [$variant]) {
            $shippables[spl_object_id($variant)] = $variant;
        }

        return new ArrayCollection(array_values($shippables));
    }

    public function getShippingWeight(): float
    {
        $weight = 0.0;
        foreach ($this->variants() as [$variant, $quantity]) {
            $weight += ($variant->getWeight() ?? 0.0) * $quantity;
        }

        return $weight;
    }

    public function getShippingVolume(): float
    {
        $volume = 0.0;
        foreach ($this->variants() as [$variant, $quantity]) {
            $volume += ($variant->getShippingVolume() ?? 0.0) * $quantity;
        }

        return $volume;
    }

    public function getShippingUnitCount(): int
    {
        return $this->cart->getTotalQuantity();
    }

    public function getShippingUnitTotal(): int
    {
        return $this->cart->getItemsTotal();
    }

    /** @return iterable<array{0: ProductVariantInterface, 1: int}> */
    private function variants(): iterable
    {
        /** @var OrderItemInterface $item */
        foreach ($this->cart->getItems() as $item) {
            $variant = $item->getVariant();
            if ($variant instanceof ProductVariantInterface) {
                yield [$variant, $item->getQuantity()];
            }
        }
    }
}
