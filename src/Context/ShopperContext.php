<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Context;

use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Customer\Context\CustomerContextInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * The principal comes from the `shop` firewall: the signed-in customer, or a guest identified by
 * a token in their PHP session (the one holding their cart). On sign-in the principal changes;
 * `GuestConversationClaimer` hands the guest's data to the customer.
 */
final class ShopperContext implements ShopperContextInterface
{
    public const GUEST_TOKEN_KEY = '_shopping_assistant.guest_token';

    /** Set when a turn comes from outside the site: that chat's customer, never the one signed in on the site. */
    public const CHANNEL_PRINCIPAL_KEY = '_shopping_assistant.channel_principal';

    public function __construct(
        private readonly CustomerContextInterface $customerContext,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function principalId(): string
    {
        $channelPrincipal = $this->channelPrincipal();
        if (null !== $channelPrincipal) {
            return $channelPrincipal;
        }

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
        return 'customer-' . Scalar::string($customer->getId());
    }

    public static function guestPrincipal(string $token): string
    {
        return 'guest-' . $token;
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
        if (null !== $this->channelPrincipal()) {
            return null;
        }

        $customer = $this->customerContext->getCustomer();

        return $customer instanceof CustomerInterface ? $customer : null;
    }

    private function channelPrincipal(): ?string
    {
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request || !$request->hasSession()) {
            return null;
        }
        $principal = $request->getSession()->get(self::CHANNEL_PRINCIPAL_KEY);

        return \is_string($principal) && '' !== $principal ? $principal : null;
    }
}
