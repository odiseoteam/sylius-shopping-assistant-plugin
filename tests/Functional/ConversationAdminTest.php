<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Functional;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMessageInterface;
use Sylius\Component\Core\Model\AdminUserInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShopUserInterface;
use Sylius\Component\Core\OrderCheckoutStates;
use Sylius\Component\Core\OrderPaymentStates;

final class ConversationAdminTest extends AdminTestCase
{
    public function testTheGridListsTheConversationWithItsChannelAndFirstMessage(): void
    {
        $this->conversationWithCart();

        $this->client->request('GET', '/admin/shopping-assistant/conversations/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'Fashion Web Store');
        self::assertSelectorTextContains('table', 'Add the Ethereal Drift t-shirt');
    }

    public function testTheGridFiltersByStageAndChannel(): void
    {
        $this->conversationWithCart();
        $channel = $this->entityManager()->getRepository(ChannelInterface::class)->findOneBy(['code' => 'FASHION_WEB']);

        $this->client->request('GET', '/admin/shopping-assistant/conversations/', ['criteria' => ['stage' => 'carted', 'channel' => $channel?->getId()]]);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'Add the Ethereal Drift t-shirt');

        $this->client->request('GET', '/admin/shopping-assistant/conversations/', ['criteria' => ['stage' => 'ordered']]);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextNotContains('body', 'Add the Ethereal Drift t-shirt');
    }

    public function testTheGridFiltersEachStage(): void
    {
        $this->inOwnBrowser('Only looking around', null);
        $this->inOwnBrowser('Something to put in the cart', null, cart: true);
        $this->inOwnBrowser('One to pay later', OrderPaymentStates::STATE_AWAITING_PAYMENT);
        $this->inOwnBrowser('One already paid', OrderPaymentStates::STATE_PAID);
        $this->signInAdmin();

        $expected = [
            'browsing' => 'Only looking around',
            'carted' => 'Something to put in the cart',
            'awaiting_payment' => 'One to pay later',
            'ordered' => 'One already paid',
        ];
        foreach ($expected as $stage => $message) {
            $this->client->request('GET', '/admin/shopping-assistant/conversations/', ['criteria' => ['stage' => $stage]]);
            self::assertResponseIsSuccessful();
            foreach ($expected as $other) {
                $other === $message
                    ? self::assertSelectorTextContains('table', $other, $stage)
                    : self::assertSelectorTextNotContains('body', $other, $stage);
            }
        }
    }

    public function testTheDetailListsTheOrdersWithTheAgentsLinesBesideTheNewCart(): void
    {
        $sessionId = $this->conversationWithCart();
        $order = $this->cartOf($sessionId);
        $variant = (string) $this->variantOf('Ethereal_Drift_T_Shirt')->getCode();
        $this->place($order);
        $this->addByChat($sessionId, 'Quantum_Pulse_T_Shirt');

        $crawler = $this->client->request('GET', '/admin/shopping-assistant/conversations/' . $this->conversation($sessionId)->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Awaiting payment');
        self::assertSelectorTextContains('body', 'Active cart');
        self::assertSelectorTextContains('body', 'Orders with the assistant\'s products');
        self::assertCount(1, $crawler->filter(\sprintf('[data-test-assisted-order="%s"]', $order->getNumber())));
        self::assertStringContainsString('1 of 1 units', $crawler->filter(\sprintf('[data-test-assisted-line="%s"]', $variant))->text());
    }

    public function testTheStatisticsShowTheConversationsAwaitingPayment(): void
    {
        $this->place($this->cartOf($this->conversationWithCart()));

        $crawler = $this->client->request('GET', '/admin/shopping-assistant/statistics', ['channel' => 'FASHION_WEB', 'period' => '7d']);

        self::assertResponseIsSuccessful();
        $note = $crawler->filter('[data-test-stat-note]');
        self::assertCount(1, $note, 'under the purchased card, not a card of its own');
        self::assertStringContainsString('+1 awaiting payment', $note->text());
        self::assertStringContainsString('awaiting_payment', (string) $note->attr('href'));
        self::assertSelectorTextContains('body', 'No orders', 'nothing paid, nothing in the revenue');
    }

    public function testWithNothingAwaitingPaymentThePurchasedCardHasNoNote(): void
    {
        $this->conversationWithCart();

        $crawler = $this->client->request('GET', '/admin/shopping-assistant/statistics', ['channel' => 'FASHION_WEB', 'period' => '7d']);

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('[data-test-stat-note]'));
    }

    public function testTheDetailShowsTheTranscriptAndTheCart(): void
    {
        $id = $this->conversation($this->conversationWithCart())->getId();

        $this->client->request('GET', '/admin/shopping-assistant/conversations/' . $id);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Add the Ethereal Drift t-shirt');
        self::assertSelectorTextContains('body', 'Added it for you.');
        self::assertSelectorTextContains('body', 'Fashion Web Store');
    }

    public function testTheTranscriptShowsTheProductsTheCardsNamed(): void
    {
        $code = (string) $this->variantOf('Ethereal_Drift_T_Shirt')->getCode();
        $this->script(
            FakeProvider::toolCall('get_product_details', ['product_id' => 'Ethereal_Drift_T_Shirt'], 'tu-1'),
            FakeProvider::toolCall('present_products', ['picks' => [
                ['product_id' => 'Ethereal_Drift_T_Shirt', 'reason' => 'Light for summer'],
                ['product_id' => 'GONE_SKU'],
            ]], 'tu-2'),
            FakeProvider::toolCall('add_to_cart', ['product_id' => $code, 'quantity' => 2], 'tu-3'),
            FakeProvider::text('Here it is.'),
        );
        $sessionId = $this->startSession();
        $this->chat($sessionId, 'Show me a t-shirt');
        $id = $this->conversation($sessionId)->getId();

        $crawler = $this->client->request('GET', '/admin/shopping-assistant/conversations/' . $id);

        self::assertResponseIsSuccessful();
        $pick = $crawler->filter('[data-test-transcript-product="Ethereal_Drift_T_Shirt"]');
        self::assertCount(1, $pick);
        self::assertStringContainsString('Ethereal Drift T-Shirt', $pick->text());
        self::assertStringContainsString('Light for summer', $pick->text());
        self::assertStringContainsString('/admin/products/', (string) $pick->filter('a')->attr('href'));
        self::assertStringContainsString('× 2', $crawler->filter(\sprintf('[data-test-transcript-product="%s"]', $code))->text());
        self::assertSelectorTextContains('[data-test-transcript-product="GONE_SKU"]', 'no longer in the catalog');
    }

    public function testTheTranscriptShowsThePlanStepsWithTheirProducts(): void
    {
        $this->script(
            FakeProvider::toolCall('get_product_details', ['product_id' => 'Ethereal_Drift_T_Shirt'], 'tu-1'),
            FakeProvider::toolCall('present_plan', [
                'title' => 'Summer outfit',
                'steps' => [
                    ['label' => 'Pick a top', 'detail' => 'Something light', 'product_ids' => ['Ethereal_Drift_T_Shirt']],
                    ['label' => 'Add shoes'],
                ],
            ], 'tu-2'),
            FakeProvider::text('Here is the plan.'),
        );
        $sessionId = $this->startSession();
        $this->chat($sessionId, 'Plan a summer outfit');
        $id = $this->conversation($sessionId)->getId();

        $crawler = $this->client->request('GET', '/admin/shopping-assistant/conversations/' . $id);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Summer outfit');
        $steps = $crawler->filter('[data-test-transcript-plan-step]');
        self::assertCount(2, $steps);
        self::assertStringContainsString('Something light', $steps->eq(0)->text());
        self::assertCount(1, $steps->eq(0)->filter('[data-test-transcript-product="Ethereal_Drift_T_Shirt"]'));
        self::assertStringContainsString('Add shoes', $steps->eq(1)->text());
    }

    public function testTheTranscriptLinksTheCustomersOrderOnly(): void
    {
        $order = $this->completedOrder();
        $number = (string) $order->getNumber();
        $customer = $order->getCustomer();
        self::assertInstanceOf(CustomerInterface::class, $customer);
        $user = $customer->getUser();
        self::assertInstanceOf(ShopUserInterface::class, $user);
        $this->client->loginUser($user, 'shop');
        $this->script(
            FakeProvider::toolCall('get_order_status', ['order_id' => $number], 'tu-1'),
            FakeProvider::toolCall('present_order_status', ['order_id' => $number, 'summary' => 'On its way', 'next_step' => 'Track it'], 'tu-2'),
            FakeProvider::toolCall('present_order_status', ['order_id' => '#999999', 'summary' => 'Unknown'], 'tu-3'),
            FakeProvider::text('Your order is on its way.'),
        );
        $sessionId = $this->startSession();
        $this->chat($sessionId, 'Where is my order?');
        $id = $this->conversation($sessionId)->getId();

        $admin = $this->entityManager()->getRepository(AdminUserInterface::class)->findOneBy(['username' => 'sylius']);
        self::assertInstanceOf(AdminUserInterface::class, $admin);
        $this->client->loginUser($admin, 'admin');
        $crawler = $this->client->request('GET', '/admin/shopping-assistant/conversations/' . $id);

        self::assertResponseIsSuccessful();
        $card = $crawler->filter(\sprintf('[data-test-transcript-order="%s"]', $number));
        self::assertStringContainsString('On its way', $card->text());
        self::assertStringContainsString('Track it', $card->text());
        self::assertStringContainsString(\sprintf('/admin/orders/%d', Scalar::int($order->getId())), (string) $card->filter('a')->attr('href'));
        $unknown = $crawler->filter('[data-test-transcript-order="#999999"]');
        self::assertStringContainsString('#999999', $unknown->text());
        self::assertCount(0, $unknown->filter('a'));
    }

    public function testTheStatisticsCountTheConversationForItsChannel(): void
    {
        $this->conversationWithCart();

        $this->client->request('GET', '/admin/shopping-assistant/statistics', ['channel' => 'FASHION_WEB', 'period' => '7d']);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Assistant statistics');
        self::assertSelectorTextContains('body', 'Added to cart');
    }

    public function testTheSalesCardShowsTheAverageOrder(): void
    {
        $this->place($this->cartOf($this->conversationWithCart()), OrderPaymentStates::STATE_PAID);

        $this->client->request('GET', '/admin/shopping-assistant/statistics', ['channel' => 'FASHION_WEB', 'period' => '7d']);

        self::assertSelectorTextContains('body', '1 order · average');
        self::assertSelectorTextNotContains('body', 'Average assisted order');
    }

    public function testDeletingAConversationTakesItsMessagesAndKeepsItsOrder(): void
    {
        $conversation = $this->conversation($this->conversationWithCart());
        $id = $conversation->getId();
        $orderId = $conversation->getOrder()?->getId();
        self::assertNotNull($orderId);

        $crawler = $this->client->request('GET', '/admin/shopping-assistant/conversations/');
        $form = $crawler->filter(\sprintf('form[action="/admin/shopping-assistant/conversations/%d"]', $id))->form();
        $this->client->submit($form);

        self::assertResponseRedirects();
        $em = $this->entityManager();
        $em->clear();
        self::assertNull($em->find(AgentConversationInterface::class, $id));
        self::assertSame(0, $em->getRepository(AgentMessageInterface::class)->count(['conversation' => $id]));
        self::assertNotNull($em->find(OrderInterface::class, $orderId));
    }

    private function completedOrder(): OrderInterface
    {
        /** @var list<OrderInterface> $orders */
        $orders = $this->entityManager()->createQueryBuilder()
            ->select('o')
            ->from(OrderInterface::class, 'o')
            ->join('o.customer', 'c')
            ->join('c.user', 'u')
            ->where('o.checkoutState = :completed')
            ->setParameter('completed', OrderCheckoutStates::STATE_COMPLETED)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();
        self::assertNotSame([], $orders, 'The fixtures have a customer with orders.');

        return $orders[0];
    }

    /** A conversation from a browser of its own, so its cart is its own; null leaves it unplaced. */
    private function inOwnBrowser(string $firstMessage, ?string $paymentState, bool $cart = false): void
    {
        $this->client->restart();
        $this->script(FakeProvider::text('Hello.'));
        $sessionId = $this->startSession();
        $this->chat($sessionId, $firstMessage);
        if (!$cart && null === $paymentState) {
            return;
        }

        $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt');
        if (null !== $paymentState) {
            $this->place($this->cartOf($sessionId), $paymentState);
        }
    }

    private function signInAdmin(): void
    {
        $admin = $this->entityManager()->getRepository(AdminUserInterface::class)->findOneBy(['username' => 'sylius']);
        self::assertInstanceOf(AdminUserInterface::class, $admin);
        $this->client->loginUser($admin, 'admin');
    }

    private function conversationWithCart(): string
    {
        $variant = $this->variantOf('Ethereal_Drift_T_Shirt');
        $this->script(
            FakeProvider::toolCall('get_product_details', ['product_id' => 'Ethereal_Drift_T_Shirt'], 'tu-1'),
            FakeProvider::toolCall('add_to_cart', ['product_id' => (string) $variant->getCode(), 'quantity' => 1], 'tu-2'),
            FakeProvider::text('Added it for you.'),
        );
        $sessionId = $this->startSession();
        $this->chat($sessionId, 'Add the Ethereal Drift t-shirt');

        return $sessionId;
    }
}
