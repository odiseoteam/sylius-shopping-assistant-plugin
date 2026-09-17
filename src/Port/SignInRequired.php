<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Port;

/** Una lectura que necesita un cliente identificado, pedida desde una sesión de invitado. */
final class SignInRequired extends \RuntimeException
{
}
