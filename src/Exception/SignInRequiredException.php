<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Exception;

/** A read that needs a signed-in customer, requested from a guest session. */
final class SignInRequiredException extends \RuntimeException
{
}
