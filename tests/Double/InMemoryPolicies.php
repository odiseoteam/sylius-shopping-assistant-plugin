<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Double;

use Odiseo\SyliusShoppingAssistantPlugin\Model\Policy;
use Odiseo\SyliusShoppingAssistantPlugin\Policy\PolicyReaderInterface;

final class InMemoryPolicies implements PolicyReaderInterface
{
    public function search(string $query, int $limit): array
    {
        if (str_contains(mb_strtolower($query), 'return')) {
            return [new Policy('page:returns', 'Returns', 'You have 30 days to return an unused product.', '/pages/returns')];
        }

        return [];
    }
}
