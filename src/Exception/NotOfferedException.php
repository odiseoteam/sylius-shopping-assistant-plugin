<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Exception;

/** Something the store doesn't offer for this item or context. Not an outage. */
final class NotOfferedException extends \RuntimeException
{
}
