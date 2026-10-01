<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\ShopUserInterface;
use Sylius\Component\Core\OrderCheckoutStates;

/** get_orders answers a signed-in customer with their orders and asks a guest to sign in. */
final class OrdersTest extends IntegrationTestCase
{
    public function testASignedInCustomerGetsTheirOrders(): void
    {
        $user = $this->userWithOrders();
        $this->client->loginUser($user, 'shop');
        $this->script(
            FakeProvider::toolCall('get_orders', [], 'tu-1'),
            FakeProvider::text('These are your orders.'),
        );

        $events = $this->chat($this->startSession(), 'Where are my orders?');

        self::assertSame([], self::ofType($events, 'error'));
        $result = $this->toolResult($this->lastModelRequest()->messages ?? []);
        $customer = $user->getCustomer();
        self::assertInstanceOf(CustomerInterface::class, $customer);
        foreach ($customer->getOrders() as $order) {
            if (OrderCheckoutStates::STATE_COMPLETED === $order->getCheckoutState()) {
                self::assertStringContainsString((string) $order->getNumber(), $result);
            }
        }
    }

    public function testAGuestIsAskedToSignIn(): void
    {
        $this->script(
            FakeProvider::toolCall('get_orders', [], 'tu-1'),
            FakeProvider::text('Please sign in.'),
        );

        $this->chat($this->startSession(), 'Where is my order?');

        self::assertStringContainsStringIgnoringCase('sign in', $this->toolResult($this->lastModelRequest()->messages ?? []));
    }

    private function userWithOrders(): ShopUserInterface
    {
        /** @var list<ShopUserInterface> $users */
        $users = $this->entityManager()->createQueryBuilder()
            ->select('u')
            ->from(ShopUserInterface::class, 'u')
            ->join('u.customer', 'c')
            ->join('c.orders', 'o')
            ->where('o.checkoutState = :completed')
            ->setParameter('completed', OrderCheckoutStates::STATE_COMPLETED)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();
        self::assertNotSame([], $users, 'The fixtures have a customer with orders.');

        return $users[0];
    }

    /** @param list<mixed> $messages */
    private function toolResult(array $messages): string
    {
        return (string) json_encode($messages[\count($messages) - 1] ?? null);
    }
}
