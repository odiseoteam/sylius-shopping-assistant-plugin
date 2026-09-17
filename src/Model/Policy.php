<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

final readonly class Policy
{
    public function __construct(
        public string $policyId,
        public string $title,
        public string $content,
        public ?string $url = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'policy_id' => $this->policyId,
            'title' => $this->title,
            'url' => $this->url,
            'content' => $this->content,
        ], static fn (mixed $v): bool => null !== $v);
    }
}
