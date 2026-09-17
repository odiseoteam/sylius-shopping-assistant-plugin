<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

final readonly class Cart
{
    /** @param list<CartLine> $lines */
    public function __construct(
        public array $lines = [],
        public string $currency = 'ARS',
        public float $itemsTotal = 0.0,
        public float $shippingTotal = 0.0,
        public float $promotionTotal = 0.0,
        public float $total = 0.0,
        public ?string $id = null,
    ) {
    }

    public function itemCount(): int
    {
        return array_sum(array_map(static fn (CartLine $l): int => $l->quantity, $this->lines));
    }

    public function line(string $productId): ?CartLine
    {
        foreach ($this->lines as $line) {
            if ($line->productId === $productId) {
                return $line;
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'items' => array_map(static fn (CartLine $l): array => $l->toArray(), $this->lines),
            'item_count' => $this->itemCount(),
            'currency' => $this->currency,
            'items_total' => $this->itemsTotal,
            'promotion_total' => $this->promotionTotal,
            'shipping_total' => $this->shippingTotal,
            'total' => $this->total,
            'cart_id' => $this->id,
        ];
    }

    /** Una línea para el modelo después de una escritura; los títulos quedan dentro del fence. */
    public function summary(): string
    {
        return \sprintf('%d item(s), total %s %s', $this->itemCount(), $this->currency, number_format($this->total, 2, '.', ''));
    }
}
