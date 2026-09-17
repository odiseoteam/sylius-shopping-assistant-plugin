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
 * Cotiza como el checkout: los métodos que Sylius resuelve para el carrito (zona, canal,
 * reglas) y el calculator de cada uno, sobre un envío hipotético al código postal que dio el
 * comprador (o el que la tienda ya conoce). Así cualquier calculator instalado cotiza igual
 * que en la tienda sin que el agente lo conozca. El que no puede cotizar (un cotizador externo
 * sin código postal, una API caída) vuelve sin costo y con una nota, para que el modelo pida
 * el dato en vez de inventarlo.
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

        // Sin país no hay zona que matchear: quedan los métodos del canal.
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
                $note = null !== $postalCode && 0.0 !== $fee ? \sprintf('Cotizado para el código postal %s.', $postalCode) : null;
            } catch (\Throwable) {
                $fee = null;
                $note = null === $postalCode
                    ? 'El costo depende del código postal de entrega; pedilo para cotizar.'
                    : \sprintf('No se pudo cotizar el envío al código postal %s en este momento.', $postalCode);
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

    /** El país de la dirección del carrito o, si la tienda vende a uno solo, ese. */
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
