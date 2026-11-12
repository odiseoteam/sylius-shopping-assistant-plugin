<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Api\Model;

use Odiseo\SyliusShoppingAssistantPlugin\Conversation\Transcript;

/**
 * One line of the transcript as the shopper saw it.
 *
 * @phpstan-import-type Tool from Transcript
 */
final readonly class TranscriptEntry
{
    /** @param list<Tool> $tools */
    public function __construct(
        public string $role,
        public ?string $text,
        public array $tools,
        public \DateTimeImmutable $createdAt,
    ) {
    }
}
