<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Policy;

/** Una política ya aplanada a texto, lista para que el ranker la puntúe. */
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
