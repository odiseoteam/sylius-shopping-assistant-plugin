<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Odiseo\SyliusShoppingAssistantPlugin\Model\FulfillmentOption;
use Odiseo\SyliusShoppingAssistantPlugin\Port\FulfillmentReader;
use Odiseo\SyliusShoppingAssistantPlugin\Port\PostalCodeHint;
use Sylius\Component\Addressing\Model\CountryInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShippingMethodInterface;
use Sylius\Component\Core\Repository\ShippingMethodRepositoryInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Sylius\Component\Shipping\Calculator\DelegatingCalculatorInterface;
use Sylius\Component\Shipping\Resolver\ShippingMethodsResolverInterface;

/**
 * Quotes like the checkout: the methods Sylius resolves for the cart (zone, channel, rules) and
 * each one's calculator, on a hypothetical shipment to the shopper's postal code (or the one the
 * shop knows). Any installed calculator quotes as in the shop. One that can't quote (no postal
 * code, an API down) returns no cost and a note, so the model asks instead of guessing.
 */
final class SyliusFulfillmentReader implements FulfillmentReader
{
    private const PICKUP_HINT = '/retiro|pickup|sucursal|local\b/iu';

    /** @param ShippingMethodRepositoryInterface<ShippingMethodInterface> $shippingMethods */
    public function __construct(
        private readonly ShippingMethodRepositoryInterface $shippingMethods,
        private readonly ShippingMethodsResolverInterface $methodsResolver,
        private readonly DelegatingCalculatorInterface $calculator,
        private readonly RepositoryInterface $countries,
        private readonly ChannelContextInterface $channelContext,
        private readonly LocaleContextInterface $localeContext,
        private readonly CartContextInterface $cartContext,
        private readonly PostalCodeHint $postalCodeHint,
    ) {
    }

    public function options(?string $postalCode): array
    {
        /** @var ChannelInterface $channel */
        $channel = $this->channelContext->getChannel();
        /** @var OrderInterface $cart */
        $cart = $this->cartContext->getCart();
        $locale = $this->localeContext->getLocaleCode();
        $currency = (string) $channel->getBaseCurrency()?->getCode();

        $postalCode = null !== $postalCode && '' !== trim($postalCode) ? trim($postalCode) : $this->postalCodeHint->postalCode();
        $countryCode = $this->countryCode($cart);
        $shipment = new QuoteShipment($cart, $countryCode, $postalCode);

        // Without a country there is no zone to match: keep the channel's methods.
        /** @var list<ShippingMethodInterface> $methods */
        $methods = null !== $countryCode && $this->methodsResolver->supports($shipment)
            ? $this->methodsResolver->getSupportedMethods($shipment)
            : $this->shippingMethods->findEnabledForChannel($channel);

        $options = [];
        foreach ($methods as $method) {
            $code = (string) $method->getCode();
            $label = (string) $method->getTranslation($locale)->getName();
            $shipment->setMethod($method);

            try {
                $fee = $this->calculator->calculate($shipment) / 100.0;
                $note = null !== $postalCode && 0.0 !== $fee ? \sprintf('Quoted for postal code %s.', $postalCode) : null;
            } catch (\Throwable) {
                $fee = null;
                $note = null === $postalCode
                    ? 'The cost depends on the delivery postal code; ask for it to quote.'
                    : \sprintf('Shipping to postal code %s could not be quoted right now.', $postalCode);
            }

            $options[] = new FulfillmentOption(
                code: $code,
                method: 1 === preg_match(self::PICKUP_HINT, $code.' '.$label) ? 'pickup' : 'delivery',
                label: $label,
                fee: $fee,
                currency: $currency,
                note: $note,
            );
        }

        return $options;
    }

    /** The cart address's country or, if the shop sells to only one, that one. */
    private function countryCode(OrderInterface $cart): ?string
    {
        $fromCart = $cart->getShippingAddress()?->getCountryCode() ?? $cart->getBillingAddress()?->getCountryCode();
        if (null !== $fromCart && '' !== $fromCart) {
            return $fromCart;
        }

        /** @var list<CountryInterface> $enabled */
        $enabled = $this->countries->findBy(['enabled' => true]);

        return 1 === \count($enabled) ? $enabled[0]->getCode() : null;
    }
}
