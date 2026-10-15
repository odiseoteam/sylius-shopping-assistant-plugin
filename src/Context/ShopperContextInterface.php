<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Context;

use Odiseo\AiConversationalAgentBundle\Host\PrincipalResolverInterface;
use Sylius\Component\Core\Model\CustomerInterface;

/**
 * Who is talking, resolved by the host from the shop session. It is the principal in the
 * agent's session store; no tool receives it.
 */
interface ShopperContextInterface extends PrincipalResolverInterface
{
    /** `customer-{id}` for a signed-in customer, `guest-{token}` for a guest. */
    public function principalId(): string;

    public function isGuest(): bool;

    /** The signed-in customer, or null for a guest or without a request. */
    public function customer(): ?CustomerInterface;

    /** @return array<string, mixed> small profile for the context block (name, etc.) */
    public function profile(): array;
}
