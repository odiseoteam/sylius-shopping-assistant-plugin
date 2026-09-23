<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Port;

/** Something the store doesn't offer for this item or context. Not an outage. */
final class NotOffered extends \RuntimeException
{
}
