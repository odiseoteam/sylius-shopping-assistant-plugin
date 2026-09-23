<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Policy;

/** A policy flattened to text, ready for the ranker. */
final readonly class PolicyDocument
{
    public function __construct(
        public string $id,
        public string $title,
        public string $body,
        public ?string $url = null,
    ) {
    }
}
