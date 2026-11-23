<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Odiseo\AiConversationalAgentBundle\Provider\Request\TurnRequest;
use Odiseo\AiConversationalAgentBundle\Provider\Response\ProviderResponse;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentOrderItemInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\ShopUserInterface;
use Sylius\Component\Core\OrderCheckoutStates;
use Sylius\Component\Core\OrderPaymentStates;
use Sylius\Component\Order\Modifier\OrderItemQuantityModifierInterface;
use Sylius\Component\Order\Modifier\OrderModifierInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\Dig;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Provider\ScriptedModelProvider;

/**
 * Requests against the test application over the default Sylius fixtures, with the model
 * replaced by a scripted provider. DAMA rolls every test back, so the fixtures stay as the build
 * left them.
 */
abstract class IntegrationTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        ScriptedModelProvider::reset();
    }

    protected function tearDown(): void
    {
        ScriptedModelProvider::reset();

        parent::tearDown();
    }

    protected function entityManager(): EntityManagerInterface
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');

        return $entityManager;
    }

    protected function script(ProviderResponse ...$responses): void
    {
        ScriptedModelProvider::queue(...$responses);
    }

    /** What the model received on its last call in the last request. */
    protected function lastModelRequest(): ?TurnRequest
    {
        /** @var ScriptedModelProvider $provider */
        $provider = static::getContainer()->get(ScriptedModelProvider::class);

        return $provider->lastRequest();
    }

    /**
     * The last tool result the model received, unfenced.
     *
     * @return array<string, mixed>
     */
    protected function lastToolResult(): array
    {
        $messages = $this->lastModelRequest()->messages ?? [];
        $json = (string) json_encode($messages[\count($messages) - 1] ?? null, \JSON_UNESCAPED_UNICODE);
        $content = Dig::string(json_decode($json, true, flags: \JSON_THROW_ON_ERROR), 'content', 0, 'content');
        self::assertSame(1, preg_match('#<storefront_data>\s*(.+?)\s*</storefront_data>#s', $content, $match));

        /** @var array<string, mixed> $result */
        $result = Dig::array(json_decode($match[1] ?? '', true, flags: \JSON_THROW_ON_ERROR));

        return $result;
    }

    protected function startSession(): string
    {
        $this->client->request('POST', '/agent/session');
        self::assertResponseStatusCodeSame(201);

        /** @var array{session_id: string} $body */
        $body = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return $body['session_id'];
    }

    /**
     * One turn, returned as the SSE events it streamed.
     *
     * @return list<array{event: string, data: array<string, mixed>}>
     */
    protected function chat(string $sessionId, string $message): array
    {
        $this->client->request('POST', '/agent/chat', server: [
            'HTTP_X_SESSION_ID' => $sessionId,
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode(['message' => $message], \JSON_THROW_ON_ERROR));

        self::assertResponseIsSuccessful();

        return self::events((string) $this->client->getInternalResponse()->getContent());
    }

    /**
     * @param list<array{event: string, data: array<string, mixed>}> $events
     *
     * @return list<array<string, mixed>>
     */
    protected static function ofType(array $events, string $type): array
    {
        return array_values(array_map(
            static fn (array $event): array => $event['data'],
            array_filter($events, static fn (array $event): bool => $type === $event['event']),
        ));
    }

    /** A real sign-in through the shop's login form, which fires the interactive login event. */
    protected function signIn(string $email, string $password = 'sylius'): void
    {
        // Since Sylius 2.3 a channel that requires verification refuses unverified accounts.
        $user = $this->entityManager()->getRepository(ShopUserInterface::class)->findOneBy(['username' => $email]);
        self::assertInstanceOf(ShopUserInterface::class, $user);
        if (null === $user->getVerifiedAt()) {
            $user->setVerifiedAt(new \DateTime());
            $this->entityManager()->flush();
        }

        $crawler = $this->client->request('GET', '/en_US/login');
        $this->client->submit($crawler->selectButton('Login')->form([
            '_username' => $email,
            '_password' => $password,
        ]));

        // A refused sign-in redirects too, back to the login page.
        self::assertResponseRedirects();
        self::assertStringNotContainsString('/login', (string) $this->client->getResponse()->headers->get('Location'), 'The sign-in was refused.');
    }

    protected function conversation(string $sessionId): AgentConversationInterface
    {
        $this->entityManager()->clear();
        /** @var AgentConversationInterface|null $conversation */
        $conversation = $this->entityManager()
            ->getRepository(AgentConversationInterface::class)
            ->findOneBy(['sessionId' => $sessionId]);
        self::assertNotNull($conversation, 'The conversation was not saved.');

        return $conversation;
    }

    protected function product(string $code): ProductInterface
    {
        /** @var ProductInterface|null $product */
        $product = $this->entityManager()->getRepository(ProductInterface::class)->findOneBy(['code' => $code]);
        self::assertNotNull($product, \sprintf('Product %s is not in the fixtures.', $code));

        return $product;
    }

    protected function variantOf(string $productCode): ProductVariantInterface
    {
        $variant = $this->product($productCode)->getEnabledVariants()->first();
        self::assertInstanceOf(ProductVariantInterface::class, $variant);

        return $variant;
    }

    /** One chat turn in which the agent reads the product and adds $quantity of its first variant. */
    protected function addByChat(string $sessionId, string $productCode, int $quantity = 1): ProductVariantInterface
    {
        $variant = $this->variantOf($productCode);
        $this->script(
            FakeProvider::toolCall('get_product_details', ['product_id' => $productCode], 'tu-1'),
            FakeProvider::toolCall('add_to_cart', ['product_id' => (string) $variant->getCode(), 'quantity' => $quantity], 'tu-2'),
            FakeProvider::text('Added.'),
        );
        $this->chat($sessionId, 'Add the ' . $productCode);

        return $variant;
    }

    /** The checkout as Sylius leaves it: placed, with the payment in $paymentState. */
    protected function place(OrderInterface $order, string $paymentState = OrderPaymentStates::STATE_AWAITING_PAYMENT): void
    {
        $order->setCheckoutState(OrderCheckoutStates::STATE_COMPLETED);
        $order->setCheckoutCompletedAt(new \DateTime());
        $order->setState(OrderInterface::STATE_NEW);
        $order->setPaymentState($paymentState);
        if (null === $order->getNumber()) {
            $order->setNumber(bin2hex(random_bytes(4)));
        }
        $this->entityManager()->flush();
    }

    /** The conversation's current cart, as a managed entity. */
    protected function cartOf(string $sessionId): OrderInterface
    {
        $order = $this->conversation($sessionId)->getOrder();
        self::assertInstanceOf(OrderInterface::class, $order);

        return $order;
    }

    /** What the customer does in the shop: a line of $variant at $quantity, or out of the cart at 0. */
    protected function customerSetsQuantity(OrderInterface $order, ProductVariantInterface $variant, int $quantity): void
    {
        $container = static::getContainer();
        /** @var OrderModifierInterface $modifier */
        $modifier = $container->get('sylius.modifier.order');
        /** @var OrderItemQuantityModifierInterface $quantities */
        $quantities = $container->get('sylius.modifier.order_item_quantity');

        // The variant may come from before a clear(); the line is looked up by code.
        $variant = $this->entityManager()->getRepository(ProductVariantInterface::class)->findOneBy(['code' => $variant->getCode()]);
        self::assertInstanceOf(ProductVariantInterface::class, $variant);
        $line = null;
        foreach ($order->getItems() as $item) {
            if ($item->getVariant()?->getCode() === $variant->getCode()) {
                $line = $item;
            }
        }

        if (0 === $quantity) {
            self::assertNotNull($line);
            $modifier->removeFromOrder($order, $line);
        } elseif (null === $line) {
            /** @var FactoryInterface<OrderItemInterface> $factory */
            $factory = $container->get('sylius.factory.order_item');
            $line = $factory->createNew();
            $line->setVariant($variant);
            $quantities->modify($line, $quantity);
            $modifier->addToOrder($order, $line);
        } else {
            $quantities->modify($line, $quantity);
        }
        $this->entityManager()->flush();
    }

    /**
     * The conversation's attributed lines, by variant code.
     *
     * @return array<string, AgentOrderItemInterface>
     */
    protected function attributed(string $sessionId): array
    {
        $lines = [];
        foreach ($this->conversation($sessionId)->getAttributedItems() as $item) {
            $lines[(string) $item->getOrderItem()?->getVariant()?->getCode()] = $item;
        }

        return $lines;
    }

    /** @return list<array{event: string, data: array<string, mixed>}> */
    private static function events(string $stream): array
    {
        $events = [];
        foreach (preg_split('/\n\n/', trim($stream)) ?: [] as $frame) {
            if (1 === preg_match('/^event: (.+)\ndata: (.*)$/s', $frame, $match)) {
                /** @var array<string, mixed> $data */
                $data = json_decode($match[2], true, flags: \JSON_THROW_ON_ERROR);
                $events[] = ['event' => $match[1], 'data' => $data];
            }
        }

        return $events;
    }
}
