<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

/**
 * What an attributed line is worth to the agent: the units it added that are still in the line,
 * and that share of the line's total (discounts in, shipping out). Amounts in minor units.
 */
final class CreditedLine
{
    public static function units(int $units, int $quantity): int
    {
        return max(0, min($units, $quantity));
    }

    public static function total(int $units, int $quantity, int $lineTotal): int
    {
        if ($quantity <= 0) {
            return 0;
        }

        return (int) round($lineTotal * self::units($units, $quantity) / $quantity);
    }
}
