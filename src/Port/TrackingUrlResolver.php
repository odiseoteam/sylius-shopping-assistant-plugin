<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Port;

use Sylius\Component\Core\Model\ShipmentInterface;

interface TrackingUrlResolver
{
    /** El link de seguimiento de un envío, o null si todavía no tiene. */
    public function trackingUrl(ShipmentInterface $shipment): ?string;
}
