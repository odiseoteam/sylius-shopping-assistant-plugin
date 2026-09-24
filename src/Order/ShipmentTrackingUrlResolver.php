<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Order;

use Sylius\Component\Core\Model\ShipmentInterface;

/** Default: the tracking Sylius stores on the shipment, code or URL. */
final class ShipmentTrackingUrlResolver implements TrackingUrlResolverInterface
{
    public function trackingUrl(ShipmentInterface $shipment): ?string
    {
        $tracking = $shipment->getTracking();

        return null !== $tracking && '' !== $tracking ? $tracking : null;
    }
}
