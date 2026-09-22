<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Tests;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\Conversation;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversation;
use Odiseo\SyliusShoppingAssistantPlugin\Port\ShopperContext;
use Odiseo\SyliusShoppingAssistantPlugin\Sylius\SyliusConversationInitializer;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\Customer;
use Sylius\Component\Core\Model\CustomerInterface;

/** A quién se le cuelga la conversación al crearla, sin leer el principal como string. */
final class ConversationInitializerTest extends TestCase
{
    public function testACustomerConversationGetsTheCustomer(): void
    {
        $customer = new Customer();
        $conversation = new AgentConversation();
        $conversation->setPrincipalId('customer-7');

        $this->initializerFor($customer, 'customer-7')->initialize($conversation);

        self::assertSame($customer, $conversation->getCustomer());
    }

    public function testAGuestConversationIsLeftAlone(): void
    {
        $conversation = new AgentConversation();
        $conversation->setPrincipalId('guest-abc');

        $this->initializerFor(null, 'guest-abc')->initialize($conversation);

        self::assertNull($conversation->getCustomer());
    }

    /**
     * El comprador del request no es el dueño de esta conversación: una consola o un job que
     * persiste la sesión de otro no le cuelga el cliente logueado.
     */
    public function testAConversationOfAnotherPrincipalIsLeftAlone(): void
    {
        $conversation = new AgentConversation();
        $conversation->setPrincipalId('customer-9');

        $this->initializerFor(new Customer(), 'customer-7')->initialize($conversation);

        self::assertNull($conversation->getCustomer());
    }

    /** Una conversación que no es la entidad de la tienda no tiene dónde colgar el cliente. */
    public function testAConversationThatIsNotTheStoresIsLeftAlone(): void
    {
        $conversation = new class extends Conversation {};
        $conversation->setPrincipalId('customer-7');

        $this->expectNotToPerformAssertions();
        $this->initializerFor(new Customer(), 'customer-7')->initialize($conversation);
    }

    private function initializerFor(?CustomerInterface $customer, string $principalId): SyliusConversationInitializer
    {
        $shopper = new class($customer, $principalId) implements ShopperContext {
            public function __construct(
                private readonly ?CustomerInterface $customer,
                private readonly string $principalId,
            ) {
            }

            public function principalId(): string
            {
                return $this->principalId;
            }

            public function isGuest(): bool
            {
                return null === $this->customer;
            }

            public function customer(): ?CustomerInterface
            {
                return $this->customer;
            }

            public function profile(): array
            {
                return [];
            }
        };

        return new SyliusConversationInitializer($shopper);
    }
}
