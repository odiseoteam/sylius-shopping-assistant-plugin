<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Port;

use Odiseo\SyliusShoppingAssistantPlugin\Model\Policy;

interface PolicyReader
{
    /** @return list<Policy> */
    public function search(string $query, int $limit): array;
}
