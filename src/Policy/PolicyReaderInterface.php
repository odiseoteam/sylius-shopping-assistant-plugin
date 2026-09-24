<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Policy;

use Odiseo\SyliusShoppingAssistantPlugin\Model\Policy;

interface PolicyReaderInterface
{
    /** @return list<Policy> */
    public function search(string $query, int $limit): array;
}
