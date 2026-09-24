<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Conversation;

use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\Conversation;
use Odiseo\SyliusShoppingAssistantPlugin\Context\ShopperContextInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Conversation\ConversationInitializer;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversation;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Channel\Context\ChannelNotFoundException;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Core\Model\Channel;
use Sylius\Component\Core\Model\Customer;
use Sylius\Component\Core\Model\CustomerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/** Which channel and customer a new conversation is linked to, without parsing the principal string. */
final class ConversationInitializerTest extends TestCase
{
    private ChannelInterface $channel;

    protected function setUp(): void
    {
        $this->channel = new Channel();
    }

    public function testACustomerConversationGetsTheChannelAndTheCustomer(): void
    {
        $customer = new Customer();
        $conversation = new AgentConversation();
        $conversation->setPrincipalId('customer-7');

        $this->initializerFor($customer, 'customer-7')->initialize($conversation);

        self::assertSame($customer, $conversation->getCustomer());
        self::assertSame($this->channel, $conversation->getChannel());
    }

    public function testAGuestConversationGetsTheChannelButNoCustomer(): void
    {
        $conversation = new AgentConversation();
        $conversation->setPrincipalId('guest-abc');

        $this->initializerFor(null, 'guest-abc')->initialize($conversation);

        self::assertNull($conversation->getCustomer());
        self::assertSame($this->channel, $conversation->getChannel());
    }

    public function testWithoutAChannelTheCustomerIsStillLinked(): void
    {
        $customer = new Customer();
        $conversation = new AgentConversation();
        $conversation->setPrincipalId('customer-7');

        $this->initializerFor($customer, 'customer-7', channel: null)->initialize($conversation);

        self::assertSame($customer, $conversation->getCustomer());
        self::assertNull($conversation->getChannel());
    }

    public function testOutsideARequestTheConversationIsLeftAlone(): void
    {
        $conversation = new AgentConversation();
        $conversation->setPrincipalId('customer-7');

        $this->initializerFor(new Customer(), 'customer-7', inRequest: false)->initialize($conversation);

        self::assertNull($conversation->getCustomer());
        self::assertNull($conversation->getChannel());
    }

    /**
     * The request's shopper doesn't own this conversation: a console or job saving someone
     * else's session must not link the signed-in customer.
     */
    public function testAConversationOfAnotherPrincipalIsLeftAlone(): void
    {
        $conversation = new AgentConversation();
        $conversation->setPrincipalId('customer-9');

        $this->initializerFor(new Customer(), 'customer-7')->initialize($conversation);

        self::assertNull($conversation->getCustomer());
        self::assertNull($conversation->getChannel());
    }

    /** A conversation that isn't the shop's entity has nowhere to link the customer. */
    public function testAConversationThatIsNotTheStoresIsLeftAlone(): void
    {
        $conversation = new class() extends Conversation {
        };
        $conversation->setPrincipalId('customer-7');

        $this->expectNotToPerformAssertions();
        $this->initializerFor(new Customer(), 'customer-7')->initialize($conversation);
    }

    private function initializerFor(
        ?CustomerInterface $customer,
        string $principalId,
        bool $inRequest = true,
        false|ChannelInterface|null $channel = false,
    ): ConversationInitializer {
        $channel = false === $channel ? $this->channel : $channel;
        $channelContext = new class($channel) implements ChannelContextInterface {
            public function __construct(private readonly ?ChannelInterface $channel)
            {
            }

            public function getChannel(): ChannelInterface
            {
                return $this->channel ?? throw new ChannelNotFoundException();
            }
        };
        $requestStack = new RequestStack();
        if ($inRequest) {
            $requestStack->push(new Request());
        }

        $shopper = new class($customer, $principalId) implements ShopperContextInterface {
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

        return new ConversationInitializer($shopper, $channelContext, $requestStack);
    }
}
