<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Order;

use Sylius\Component\Core\Model\ShipmentInterface;

interface TrackingUrlResolverInterface
{
    /** A shipment's tracking link, or null if it has none yet. */
    public function trackingUrl(ShipmentInterface $shipment): ?string;
}
