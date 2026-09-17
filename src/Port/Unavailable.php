<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Port;

/**
 * Un producto o variante que existe pero no se puede comprar ahora (sin stock, deshabilitado).
 * El mensaje nombra ids nada más: qué no está y, para una variante, qué hermanas sí tienen stock.
 */
final class Unavailable extends \RuntimeException
{
}
