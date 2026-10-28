<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Order;

use Odiseo\SyliusShoppingAssistantPlugin\Catalog\ProductMapper;
use Odiseo\SyliusShoppingAssistantPlugin\Exception\SignInRequiredException;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Order;
use Odiseo\SyliusShoppingAssistantPlugin\Model\OrderLine;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Sylius\Component\Core\Repository\OrderRepositoryInterface;
use Sylius\Component\Customer\Context\CustomerContextInterface;
use Sylius\Component\Product\Model\ProductOptionValueInterface;

/**
 * The signed-in customer's orders only: guests have no history and the tool asks the model to
 * have them sign in. The model sees order, payment and shipping states, with the shop's
 * tracking link.
 */
final class OrderReader implements OrderReaderInterface
{
    /** @param OrderRepositoryInterface<OrderInterface> $orders */
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly CustomerContextInterface $customerContext,
        private readonly ProductMapper $mapper,
        private readonly TrackingUrlResolverInterface $tracking,
    ) {
    }

    public function recent(int $limit): array
    {
        $customer = $this->customer();
        $placed = array_filter(
            $this->orders->findByCustomer($customer),
            static fn (OrderInterface $order): bool => OrderInterface::STATE_CART !== $order->getState(),
        );
        usort($placed, static fn (OrderInterface $a, OrderInterface $b): int => ($b->getCheckoutCompletedAt() ?? $b->getCreatedAt()) <=> ($a->getCheckoutCompletedAt() ?? $a->getCreatedAt()));

        return array_map($this->map(...), \array_slice($placed, 0, $limit));
    }

    public function find(string $orderId): ?Order
    {
        $order = $this->orders->findOneByNumberAndCustomer(ltrim($orderId, '#'), $this->customer());

        return $order instanceof OrderInterface && OrderInterface::STATE_CART !== $order->getState() ? $this->map($order) : null;
    }

    private function customer(): CustomerInterface
    {
        $customer = $this->customerContext->getCustomer();
        if (!$customer instanceof CustomerInterface) {
            throw new SignInRequiredException('guest session');
        }

        return $customer;
    }

    private function map(OrderInterface $order): Order
    {
        $locale = $this->mapper->locale();
        $lines = [];
        /** @var OrderItemInterface $item */
        foreach ($order->getItems() as $item) {
            $variant = $item->getVariant();
            $product = $variant?->getProduct();
            $effectivelySimple = $product instanceof ProductInterface && $this->mapper->isEffectivelySimple($product);
            $optionValues = [];
            if (null !== $variant) {
                /** @var ProductOptionValueInterface $value */
                foreach ($variant->getOptionValues() as $value) {
                    $optionValues[(string) $value->getOption()?->getTranslation($locale)->getName()] = (string) $value->getTranslation($locale)->getValue();
                }
            }
            $lines[] = new OrderLine(
                productId: $effectivelySimple ? (string) $product->getCode() : (string) $variant?->getCode(),
                title: (string) $item->getProductName() . (!$effectivelySimple && null !== $item->getVariantName() ? ' — ' . $item->getVariantName() : ''),
                quantity: $item->getQuantity(),
                unitPrice: $item->getUnitPrice() / 100,
                optionValues: $optionValues,
                variantOf: $effectivelySimple ? null : (string) $product?->getCode(),
            );
        }

        /** @var ShipmentInterface|null $shipment */
        $shipment = $order->getShipments()->first() ?: null;

        return new Order(
            orderId: (string) $order->getNumber(),
            status: (string) $order->getState(),
            placedAt: \DateTimeImmutable::createFromInterface($order->getCheckoutCompletedAt() ?? $order->getCreatedAt() ?? new \DateTimeImmutable()),
            total: $order->getTotal() / 100,
            currency: (string) $order->getCurrencyCode(),
            lines: $lines,
            paymentState: $order->getPaymentState(),
            shippingState: $order->getShippingState(),
            shippingMethod: $shipment?->getMethod()?->getTranslation($locale)->getName(),
            trackingUrl: null !== $shipment ? $this->tracking->trackingUrl($shipment) : null,
        );
    }
}
