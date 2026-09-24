<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Double;

use Odiseo\SyliusShoppingAssistantPlugin\Model\Policy;
use Odiseo\SyliusShoppingAssistantPlugin\Policy\PolicyReaderInterface;

final class InMemoryPolicies implements PolicyReaderInterface
{
    public function search(string $query, int $limit): array
    {
        if (str_contains(mb_strtolower($query), 'devol')) {
            return [new Policy('page:devoluciones', 'Devoluciones', 'Tenés 30 días para devolver un producto sin uso.', '/pages/devoluciones')];
        }

        return [];
    }
}
