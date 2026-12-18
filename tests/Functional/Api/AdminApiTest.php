<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Functional\Api;

use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversation;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMessage;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentOrderItem;
use Sylius\Component\Core\Model\AdminUserInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Core\OrderCheckoutStates;
use Sylius\Component\Core\OrderPaymentStates;
use Sylius\Resource\Factory\FactoryInterface;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration\IntegrationTestCase;

/** The admin API: conversations and their messages, read only. */
final class AdminApiTest extends IntegrationTestCase
{
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = $this->entityManager()->getRepository(AdminUserInterface::class)->findOneBy(['username' => 'sylius']);
        self::assertInstanceOf(AdminUserInterface::class, $admin);
        $admin->addRole('ROLE_API_ACCESS');
        $this->entityManager()->flush();

        $tokenManager = self::getContainer()->get('lexik_jwt_authentication.jwt_manager');
        self::assertInstanceOf(JWTTokenManagerInterface::class, $tokenManager);
        $this->token = $tokenManager->create($admin);
    }

    public function testItRequiresAnAdministrator(): void
    {
        foreach (['/api/v2/admin/shopping-assistant/conversations', '/api/v2/admin/shopping-assistant/conversations/1/messages'] as $uri) {
            $this->client->request('GET', $uri, server: ['HTTP_ACCEPT' => 'application/json']);

            self::assertResponseStatusCodeSame(401);
        }
    }

    public function testTheConversationLeavesTheSessionAndStateOut(): void
    {
        $conversation = $this->newConversation('session-secret');

        $listed = $this->get('/api/v2/admin/shopping-assistant/conversations');
        self::assertSame([$conversation->getId()], array_column($listed, 'id'));

        $shown = $this->get('/api/v2/admin/shopping-assistant/conversations/' . $conversation->getId());
        self::assertSame('/api/v2/admin/channels/FASHION_WEB', $shown['channel']);
        self::assertArrayHasKey('expiresAt', $shown);
        foreach (['sessionId', 'principalId', 'state', 'pendingAppEvents', 'version'] as $hidden) {
            self::assertArrayNotHasKey($hidden, $shown);
        }
        self::assertStringNotContainsString('session-secret', (string) $this->client->getResponse()->getContent());
    }

    public function testTheConversationsFilterByChannelAndCustomer(): void
    {
        $customer = $this->entityManager()->getRepository(CustomerInterface::class)->findOneBy(['email' => 'shop@example.com']);
        self::assertInstanceOf(CustomerInterface::class, $customer);
        $guest = $this->newConversation('guest');
        $signedIn = $this->newConversation('signed-in', $customer);

        self::assertSame([$signedIn->getId()], array_column($this->get('/api/v2/admin/shopping-assistant/conversations?customer.email=shop@example.com'), 'id'));
        self::assertEqualsCanonicalizing([$guest->getId(), $signedIn->getId()], array_column($this->get('/api/v2/admin/shopping-assistant/conversations?channel.code=FASHION_WEB'), 'id'));
        self::assertSame([], $this->get('/api/v2/admin/shopping-assistant/conversations?channel.code=NOPE'));
    }

    public function testTheConversationShowsTheOrderByNumberAndACartWithout(): void
    {
        $withCart = $this->newConversation('with-cart');
        $withCart->setOrder($this->cart());
        $withOrder = $this->newConversation('with-order');
        $order = $this->completedOrder();
        $withOrder->setOrder($order);
        $this->entityManager()->flush();

        $listed = array_column($this->get('/api/v2/admin/shopping-assistant/conversations'), 'orderNumber', 'id');
        self::assertEquals([$withCart->getId() => null, $withOrder->getId() => $order->getNumber()], $listed);

        $shown = $this->get('/api/v2/admin/shopping-assistant/conversations/' . $withCart->getId());
        self::assertNull($shown['orderNumber']);
        self::assertArrayNotHasKey('order', $shown);
        self::assertSame($order->getNumber(), $this->get('/api/v2/admin/shopping-assistant/conversations/' . $withOrder->getId())['orderNumber']);
    }

    public function testTheConversationShowsItsStageAndTheOrdersWithTheAgentsLines(): void
    {
        $browsing = $this->newConversation('browsing');
        $buying = $this->newConversation('buying');
        $order = $this->completedOrder();
        $order->setState(OrderInterface::STATE_NEW);
        $order->setPaymentState(OrderPaymentStates::STATE_AWAITING_PAYMENT);
        $item = $order->getItems()->first();
        self::assertInstanceOf(OrderItemInterface::class, $item);
        $attributed = new AgentOrderItem();
        $attributed->setConversation($buying);
        $attributed->setOrderItem($item);
        $attributed->setUnits(1);
        $attributed->setCreatedAt(new \DateTimeImmutable());
        $attributed->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager()->persist($attributed);
        $this->entityManager()->flush();
        $this->entityManager()->clear();

        $listed = array_column($this->get('/api/v2/admin/shopping-assistant/conversations'), 'stage', 'id');
        self::assertSame('browsing', $listed[$browsing->getId()] ?? null);
        $numbers = array_column($this->get('/api/v2/admin/shopping-assistant/conversations'), 'orderNumbers', 'id');
        self::assertSame([], $numbers[$browsing->getId()] ?? null);

        $shown = $this->get('/api/v2/admin/shopping-assistant/conversations/' . $buying->getId());
        self::assertSame('awaiting_payment', $shown['stage']);
        self::assertSame([$order->getNumber()], $shown['orderNumbers']);
        self::assertNull($shown['orderNumber'], 'the linked cart stays as it was: none');
    }

    public function testTheMessagesAreTheTranscriptTheShopperSaw(): void
    {
        $conversation = $this->newConversation('with-messages');
        $this->message($conversation, 3, 'user', null, ['content' => [['type' => 'tool_result', 'tool_use_id' => 't1', 'content' => 'tool_secret']]]);
        $this->message($conversation, 0, 'user', 'I need a gift');
        $this->message($conversation, 1, 'assistant', null, ['content' => [['type' => 'tool_use', 'id' => 't0', 'name' => 'search_products', 'input' => ['query' => 'tool_secret']]]]);
        $this->message($conversation, 2, 'assistant', null, ['content' => [['type' => 'tool_use', 'id' => 't1', 'name' => 'present_products', 'input' => [
            'picks' => [['product_id' => 'mug_blue', 'reason' => 'Fits the budget']],
        ]]]]);
        $this->message($conversation, 4, 'assistant', 'Here is one idea.');
        $other = $this->newConversation('other');
        $this->message($other, 0, 'user', 'Not this one');

        $entries = $this->get(\sprintf('/api/v2/admin/shopping-assistant/conversations/%d/messages', $conversation->getId()));

        self::assertSame(['user', 'assistant', 'assistant'], array_column($entries, 'role'));
        self::assertSame(['I need a gift', null, 'Here is one idea.'], array_column($entries, 'text'));
        self::assertIsArray($entries[1]);
        self::assertSame([[
            'name' => 'present_products',
            'title' => null,
            'products' => [['code' => 'mug_blue', 'note' => 'Fits the budget', 'quantity' => null]],
            'steps' => [],
            'order' => null,
        ]], $entries[1]['tools']);
        self::assertStringNotContainsString('tool_secret', (string) $this->client->getResponse()->getContent());
    }

    public function testTheTranscriptAnswersInJsonLdToo(): void
    {
        $conversation = $this->newConversation('json-ld');
        $this->message($conversation, 0, 'user', 'Hello');

        $this->client->request('GET', \sprintf('/api/v2/admin/shopping-assistant/conversations/%d/messages', $conversation->getId()), server: [
            'HTTP_ACCEPT' => 'application/ld+json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->token,
        ]);

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('"text":"Hello"', (string) $this->client->getResponse()->getContent());
    }

    public function testTheTranscriptOfAMissingConversationIsNotFound(): void
    {
        $this->client->request('GET', '/api/v2/admin/shopping-assistant/conversations/999999/messages', server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->token,
        ]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testAMessageHasNoAddressOfItsOwn(): void
    {
        $conversation = $this->newConversation('no-item');
        $message = $this->message($conversation, 0, 'user', 'Hello');

        $this->client->request('GET', '/api/v2/agent-messages/' . $message->getId(), server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(404);
    }

    /** @return array<array-key, mixed> */
    private function get(string $uri): array
    {
        $this->client->request('GET', $uri, server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->token,
        ]);
        self::assertResponseIsSuccessful();

        /** @var array<array-key, mixed> $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return $data;
    }

    private function newConversation(string $sessionId, ?CustomerInterface $customer = null): AgentConversationInterface
    {
        $conversation = new AgentConversation();
        $conversation->setSessionId($sessionId);
        $conversation->setPrincipalId('principal-' . $sessionId);
        $conversation->setState(['secret' => 'state']);
        $conversation->setChannel($this->channel());
        $conversation->setCustomer($customer);
        $this->entityManager()->persist($conversation);
        $this->entityManager()->flush();

        return $conversation;
    }

    /** @param array<string, mixed> $payload */
    private function message(AgentConversationInterface $conversation, int $position, string $role, ?string $text, array $payload = []): AgentMessage
    {
        $message = new AgentMessage();
        $message->setConversation($conversation);
        $message->setPosition($position);
        $message->setRole($role);
        $message->setText($text);
        $message->setPayload($payload);
        $this->entityManager()->persist($message);
        $this->entityManager()->flush();

        return $message;
    }

    /** A cart has neither token nor number until the checkout completes. */
    private function cart(): OrderInterface
    {
        $factory = self::getContainer()->get('sylius.factory.order');
        self::assertInstanceOf(FactoryInterface::class, $factory);
        $cart = $factory->createNew();
        self::assertInstanceOf(OrderInterface::class, $cart);
        $channel = $this->channel();
        $cart->setChannel($channel);
        $cart->setCurrencyCode((string) $channel->getBaseCurrency()?->getCode());
        $cart->setLocaleCode((string) $channel->getDefaultLocale()?->getCode());
        $this->entityManager()->persist($cart);
        $this->entityManager()->flush();
        self::assertNull($cart->getTokenValue());

        return $cart;
    }

    private function completedOrder(): OrderInterface
    {
        $order = $this->entityManager()->getRepository(OrderInterface::class)->findOneBy(['checkoutState' => OrderCheckoutStates::STATE_COMPLETED]);
        self::assertInstanceOf(OrderInterface::class, $order);
        self::assertNotNull($order->getNumber());

        return $order;
    }

    private function channel(): ChannelInterface
    {
        $channel = $this->entityManager()->getRepository(ChannelInterface::class)->findOneBy(['code' => 'FASHION_WEB']);
        self::assertInstanceOf(ChannelInterface::class, $channel);

        return $channel;
    }
}
