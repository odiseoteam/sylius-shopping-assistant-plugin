<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Odiseo\SyliusShoppingAssistantPlugin\Port\ShopperContext;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Customer\Context\CustomerContextInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * El principal sale del firewall `shop`: el cliente logueado, o un invitado identificado por un
 * token que vive en su sesión PHP (la misma que lleva su carrito). Un invitado que se loguea
 * cambia de principal; `GuestConversationClaimer` le pasa lo suyo al cliente.
 */
final class SyliusShopperContext implements ShopperContext
{
    public const GUEST_TOKEN_KEY = '_shopping_assistant.guest_token';

    public function __construct(
        private readonly CustomerContextInterface $customerContext,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function principalId(): string
    {
        $customer = $this->customer();
        if (null !== $customer) {
            return self::customerPrincipal($customer);
        }

        $session = $this->requestStack->getSession();
        $token = $session->get(self::GUEST_TOKEN_KEY);
        if (!\is_string($token) || '' === $token) {
            $token = bin2hex(random_bytes(9));
            $session->set(self::GUEST_TOKEN_KEY, $token);
        }

        return self::guestPrincipal($token);
    }

    public static function customerPrincipal(CustomerInterface $customer): string
    {
        return 'customer-'.$customer->getId();
    }

    public static function guestPrincipal(string $token): string
    {
        return 'guest-'.$token;
    }

    public function isGuest(): bool
    {
        return null === $this->customer();
    }

    public function profile(): array
    {
        $customer = $this->customer();
        if (null === $customer) {
            return ['signed_in' => false];
        }

        return array_filter([
            'signed_in' => true,
            'name' => trim((string) $customer->getFirstName()),
        ], static fn (mixed $v): bool => '' !== $v);
    }

    public function customer(): ?CustomerInterface
    {
        $customer = $this->customerContext->getCustomer();

        return $customer instanceof CustomerInterface ? $customer : null;
    }
}
