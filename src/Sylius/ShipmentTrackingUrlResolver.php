<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Odiseo\SyliusShoppingAssistantPlugin\Port\TrackingUrlResolver;
use Sylius\Component\Core\Model\ShipmentInterface;

/** Default: the tracking Sylius stores on the shipment, code or URL. */
final class ShipmentTrackingUrlResolver implements TrackingUrlResolver
{
    public function trackingUrl(ShipmentInterface $shipment): ?string
    {
        $tracking = $shipment->getTracking();

        return null !== $tracking && '' !== $tracking ? $tracking : null;
    }
}
