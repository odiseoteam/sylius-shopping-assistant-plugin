<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMemoryFactInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Core\OrderCheckoutStates;
use Sylius\Component\Core\OrderPaymentStates;
use Sylius\Component\Order\Modifier\OrderItemQuantityModifierInterface;
use Sylius\Component\Order\Modifier\OrderModifierInterface;
use Sylius\Component\Order\Processor\OrderProcessorInterface;
use Sylius\Resource\Factory\FactoryInterface;

/** Signing in hands the guest's conversations and memory to the customer, as Sylius does with the cart. */
final class GuestClaimTest extends IntegrationTestCase
{
    private const EMAIL = 'shop@example.com';

    public function testTheGuestConversationAndMemoryMoveToTheCustomer(): void
    {
        $sessionId = $this->guestConversation();
        $guest = $this->conversation($sessionId)->getPrincipalId();
        self::assertStringStartsWith('guest-', $guest);

        $customer = $this->customer();
        $customerPrincipal = 'customer-' . Scalar::string($customer->getId());
        $this->fact($guest, 'size', 'M', '-1 hour');
        $this->fact($guest, 'color', 'navy', '-1 hour');
        $this->fact($customerPrincipal, 'size', 'L', '-2 hours');

        $this->signIn(self::EMAIL);

        $conversation = $this->conversation($sessionId);
        self::assertSame($customerPrincipal, $conversation->getPrincipalId());
        self::assertSame($customer->getId(), $conversation->getCustomer()?->getId());
        self::assertSame(['color' => 'navy', 'size' => 'M'], $this->facts($customerPrincipal), 'The newest fact per key wins.');
        self::assertSame([], $this->facts($guest));

        $this->script(FakeProvider::text('Welcome back.'));
        self::assertSame([], self::ofType($this->chat($sessionId, 'Hi again'), 'error'), 'The same session keeps answering.');
    }

    public function testSigningInToACustomersNewerCartMovesTheOpenConversationThere(): void
    {
        $sessionId = $this->guestConversation(addToCart: true);
        $placed = $this->placedConversation($this->conversation($sessionId)->getPrincipalId());
        $placedOrder = $placed->getOrder()?->getId();
        $customerCart = $this->customerCart();

        $this->signIn(self::EMAIL);

        self::assertSame($customerCart, $this->conversation($sessionId)->getOrder()?->getId());
        self::assertSame(ConversationStage::Carted, $this->conversation($sessionId)->getStage());
        self::assertSame($placedOrder, $this->conversation($placed->getSessionId())->getOrder()?->getId(), 'A placed order is left alone.');

        // The customer's cart holds nothing the agent added: buying it is not the agent's sale.
        $this->place($this->cartOf($sessionId), OrderPaymentStates::STATE_PAID);
        self::assertSame(ConversationStage::Carted, $this->conversation($sessionId)->getStage());
        self::assertSame([], $this->conversation($sessionId)->getOrderNumbers());
    }

    public function testAnAdministratorSigningInClaimsNothing(): void
    {
        $sessionId = $this->guestConversation();
        $guest = $this->conversation($sessionId)->getPrincipalId();

        $crawler = $this->client->request('GET', '/admin/login');
        $this->client->submit($crawler->selectButton('Login')->form(['_username' => 'sylius', '_password' => 'sylius']));

        self::assertSame($guest, $this->conversation($sessionId)->getPrincipalId());
    }

    private function guestConversation(bool $addToCart = false): string
    {
        $responses = [FakeProvider::toolCall('get_product_details', ['product_id' => 'Ethereal_Drift_T_Shirt'], 'tu-1')];
        if ($addToCart) {
            $variant = $this->variantOf('Ethereal_Drift_T_Shirt');
            $responses[] = FakeProvider::toolCall('add_to_cart', ['product_id' => (string) $variant->getCode(), 'quantity' => 1], 'tu-2');
        }
        $responses[] = FakeProvider::text('Done.');
        $this->script(...$responses);

        $sessionId = $this->startSession();
        $this->chat($sessionId, 'Show me the Ethereal Drift t-shirt');

        return $sessionId;
    }

    /** Another conversation of the same guest whose cart already became an order. */
    private function placedConversation(string $guest): AgentConversationInterface
    {
        $order = $this->entityManager()->getRepository(OrderInterface::class)->findOneBy(['checkoutState' => OrderCheckoutStates::STATE_COMPLETED]);
        self::assertInstanceOf(OrderInterface::class, $order);

        /** @var FactoryInterface<AgentConversationInterface> $factory */
        $factory = static::getContainer()->get('odiseo_shopping_assistant.factory.conversation');
        $conversation = $factory->createNew();
        $conversation->setSessionId(bin2hex(random_bytes(16)));
        $conversation->setPrincipalId($guest);
        $conversation->setOrder($order);
        $this->entityManager()->persist($conversation);
        $this->entityManager()->flush();

        return $conversation;
    }

    /** A cart of the customer, newer than the guest's, that Sylius picks on sign-in. */
    private function customerCart(): int
    {
        $container = static::getContainer();
        /** @var FactoryInterface<OrderInterface> $orders */
        $orders = $container->get('sylius.factory.order');
        /** @var FactoryInterface<OrderItemInterface> $items */
        $items = $container->get('sylius.factory.order_item');
        /** @var OrderItemQuantityModifierInterface $quantity */
        $quantity = $container->get('sylius.modifier.order_item_quantity');
        /** @var OrderModifierInterface $modifier */
        $modifier = $container->get('sylius.modifier.order');
        /** @var OrderProcessorInterface $processor */
        $processor = $container->get('sylius.order_processing.order_processor');

        $channel = $this->entityManager()->getRepository(ChannelInterface::class)->findOneBy(['code' => 'FASHION_WEB']);
        self::assertInstanceOf(ChannelInterface::class, $channel);

        $cart = $orders->createNew();
        $cart->setChannel($channel);
        $cart->setCustomerWithAuthorization($this->customer());
        $cart->setCurrencyCode((string) $channel->getBaseCurrency()?->getCode());
        $cart->setLocaleCode((string) $channel->getDefaultLocale()?->getCode());

        $item = $items->createNew();
        $item->setVariant($this->variantOf('Quantum_Pulse_T_Shirt'));
        $quantity->modify($item, 1);
        $modifier->addToOrder($cart, $item);
        $processor->process($cart);

        $this->entityManager()->persist($cart);
        $this->entityManager()->flush();

        return Scalar::int($cart->getId());
    }

    private function customer(): CustomerInterface
    {
        $customer = $this->entityManager()->getRepository(CustomerInterface::class)->findOneBy(['email' => self::EMAIL]);
        self::assertInstanceOf(CustomerInterface::class, $customer);

        return $customer;
    }

    private function fact(string $subject, string $key, string $value, string $age): void
    {
        /** @var FactoryInterface<AgentMemoryFactInterface> $factory */
        $factory = static::getContainer()->get('odiseo_shopping_assistant.factory.memory_fact');
        $fact = $factory->createNew();
        $fact->setSubject($subject);
        $fact->setFactKey($key);
        $fact->setFactValue($value);
        $fact->setCategory('preference');
        $fact->setUpdatedAt(new \DateTimeImmutable($age));
        $this->entityManager()->persist($fact);
        $this->entityManager()->flush();
    }

    /** @return array<string, string> */
    private function facts(string $subject): array
    {
        $this->entityManager()->clear();
        /** @var list<AgentMemoryFactInterface> $facts */
        $facts = $this->entityManager()->getRepository(AgentMemoryFactInterface::class)->findBy(['subject' => $subject], ['factKey' => 'ASC']);

        $values = [];
        foreach ($facts as $fact) {
            $values[$fact->getFactKey()] = $fact->getFactValue();
        }

        return $values;
    }
}
