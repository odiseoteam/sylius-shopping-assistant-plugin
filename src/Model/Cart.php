<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

final readonly class Cart
{
    /** @param list<CartLine> $lines */
    public function __construct(
        public array $lines,
        public string $currency,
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

    /**
     * One line for the model after a write; titles stay inside the fence. The total comes broken
     * down: with the total alone, the model took the shipping for a difference it couldn't explain.
     */
    public function summary(): string
    {
        $parts = ['items ' . $this->money($this->itemsTotal)];
        if (0.0 !== $this->shippingTotal) {
            $parts[] = 'shipping ' . $this->money($this->shippingTotal);
        }
        if (0.0 !== $this->promotionTotal) {
            $parts[] = 'discount ' . $this->money($this->promotionTotal);
        }
        $parts[] = 'total ' . $this->money($this->total);

        return \sprintf('%d item(s): %s', $this->itemCount(), implode(', ', $parts));
    }

    private function money(float $amount): string
    {
        return $this->currency . ' ' . number_format($amount, 2, '.', '');
    }
}
