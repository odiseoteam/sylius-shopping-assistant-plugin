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

    public function testADeclaredRangeKeepsItsNumericBounds(): void
    {
        $filters = SearchFilters::fromToolInput(['ranges' => [
            'height_cm' => ['min' => 145, 'max' => '155'],
            'weight_kg' => ['min' => 1],
            'width_cm' => ['min' => 'wide'],
        ]], [], ['height_cm', 'width_cm']);

        self::assertSame(['height_cm' => ['min' => 145.0, 'max' => 155.0]], $filters->ranges);
    }

    public function testAnUndeclaredSortFallsBackToRelevance(): void
    {
        self::assertSame('relevance', SearchFilters::fromToolInput(['sort' => 'height_desc'])->sort);
    }
}
