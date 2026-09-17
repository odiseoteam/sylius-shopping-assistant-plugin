<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Odiseo\SyliusShoppingAssistantPlugin\Port\TrackingUrlResolver;
use Sylius\Component\Core\Model\ShipmentInterface;

/** Default: el tracking que Sylius guarda en el envío, sea código o URL. */
final class ShipmentTrackingUrlResolver implements TrackingUrlResolver
{
    public function trackingUrl(ShipmentInterface $shipment): ?string
    {
        $tracking = $shipment->getTracking();

        return null !== $tracking && '' !== $tracking ? $tracking : null;
    }
}
