<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Model;

use Odiseo\SyliusShoppingAssistantPlugin\Model\SearchFilters;
use PHPUnit\Framework\TestCase;

/** Which result orders a tool call can ask for. */
final class SearchFiltersTest extends TestCase
{
    public function testADeclaredStoreSortIsAccepted(): void
    {
        self::assertSame('height_desc', SearchFilters::fromToolInput(['sort' => 'height_desc'], ['height_desc'])->sort);
    }

    public function testAnUndeclaredSortFallsBackToRelevance(): void
    {
        self::assertSame('relevance', SearchFilters::fromToolInput(['sort' => 'height_desc'])->sort);
    }
}
