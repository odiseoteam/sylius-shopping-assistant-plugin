<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Odiseo\SyliusShoppingAssistantPlugin\Model\Order;
use Odiseo\SyliusShoppingAssistantPlugin\Model\OrderLine;
use Odiseo\SyliusShoppingAssistantPlugin\Port\OrderReader;
use Odiseo\SyliusShoppingAssistantPlugin\Port\SignInRequired;
use Odiseo\SyliusShoppingAssistantPlugin\Port\TrackingUrlResolver;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Sylius\Component\Core\Repository\OrderRepositoryInterface;
use Sylius\Component\Customer\Context\CustomerContextInterface;
use Sylius\Component\Product\Model\ProductOptionValueInterface;

/**
 * Los pedidos del cliente logueado, y nada más: un invitado no tiene historial y la tool le
 * dice al modelo que pida iniciar sesión. El estado que ve el modelo es el del pedido más el
 * de pago y envío, con el link de seguimiento que resuelva la tienda.
 */
final class SyliusOrderReader implements OrderReader
{
    /** @param OrderRepositoryInterface<OrderInterface> $orders */
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly CustomerContextInterface $customerContext,
        private readonly ProductMapper $mapper,
        private readonly TrackingUrlResolver $tracking,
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
            throw new SignInRequired('guest session');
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
            $isSimple = $product instanceof ProductInterface && $product->isSimple();
            $optionValues = [];
            if (null !== $variant) {
                /** @var ProductOptionValueInterface $value */
                foreach ($variant->getOptionValues() as $value) {
                    $optionValues[(string) $value->getOption()?->getTranslation($locale)->getName()] = (string) $value->getTranslation($locale)->getValue();
                }
            }
            $lines[] = new OrderLine(
                productId: $isSimple ? (string) $product->getCode() : (string) $variant?->getCode(),
                title: (string) $item->getProductName().(!$isSimple && null !== $item->getVariantName() ? ' — '.$item->getVariantName() : ''),
                quantity: $item->getQuantity(),
                unitPrice: $item->getUnitPrice() / 100,
                optionValues: $optionValues,
                variantOf: $isSimple ? null : (string) $product?->getCode(),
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
