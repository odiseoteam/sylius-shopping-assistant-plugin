<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

final readonly class Order
{
    /** @param list<OrderLine> $lines */
    public function __construct(
        public string $orderId,
        public string $status,
        public \DateTimeImmutable $placedAt,
        public float $total,
        public string $currency = 'ARS',
        public array $lines = [],
        public ?string $paymentState = null,
        public ?string $shippingState = null,
        public ?string $shippingMethod = null,
        public ?string $trackingUrl = null,
        public ?string $estimatedDelivery = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'order_id' => $this->orderId,
            'status' => $this->status,
            'placed_at' => $this->placedAt->format(\DateTimeInterface::ATOM),
            'total' => $this->total,
            'currency' => $this->currency,
            'payment_state' => $this->paymentState,
            'shipping_state' => $this->shippingState,
            'shipping_method' => $this->shippingMethod,
            'tracking_url' => $this->trackingUrl,
            'estimated_delivery' => $this->estimatedDelivery,
            'items' => array_map(static fn (OrderLine $l): array => $l->toArray(), $this->lines),
        ], static fn (mixed $v): bool => null !== $v);
    }
}
