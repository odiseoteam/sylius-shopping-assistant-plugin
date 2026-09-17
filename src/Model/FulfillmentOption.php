<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

final readonly class FulfillmentOption
{
    public function __construct(
        public string $code,
        public string $method,
        public string $label,
        public ?float $fee,
        public string $currency = 'ARS',
        public ?string $eta = null,
        public ?string $note = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'code' => $this->code,
            'method' => $this->method,
            'label' => $this->label,
            'fee' => $this->fee,
            'currency' => $this->currency,
            'eta' => $this->eta,
            'note' => $this->note,
        ], static fn (mixed $v): bool => null !== $v);
    }
}
