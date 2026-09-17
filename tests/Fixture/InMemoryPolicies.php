<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Tests\Fixture;

use Odiseo\SyliusShoppingAssistantPlugin\Model\Policy;
use Odiseo\SyliusShoppingAssistantPlugin\Port\PolicyReader;

final class InMemoryPolicies implements PolicyReader
{
    public function search(string $query, int $limit): array
    {
        if (str_contains(mb_strtolower($query), 'devol')) {
            return [new Policy('page:devoluciones', 'Devoluciones', 'Tenés 30 días para devolver un producto sin uso.', '/pages/devoluciones')];
        }

        return [];
    }
}
