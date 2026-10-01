<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Exception;

/**
 * A product or variant that exists but can't be bought now (out of stock, disabled). The message
 * names ids only: what is missing and, for a variant, which siblings are in stock.
 */
final class UnavailableException extends \RuntimeException
{
}
