<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Conversation\Event;

use Sylius\Component\Core\Model\CustomerInterface;

/**
 * A guest signed in and their conversations now belong to the customer. Dispatched inside the
 * claim's transaction, so a listener's own writes go or fail with it.
 */
final class GuestConversationsClaimed
{
    public function __construct(
        public readonly string $guestPrincipal,
        public readonly string $customerPrincipal,
        public readonly CustomerInterface $customer,
    ) {
    }
}
