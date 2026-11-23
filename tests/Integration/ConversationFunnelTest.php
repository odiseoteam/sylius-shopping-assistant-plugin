<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentOrderItemInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Odiseo\SyliusShoppingAssistantPlugin\Statistics\ConversationStatistics;
use Odiseo\SyliusShoppingAssistantPlugin\Statistics\ConversationStatisticsProvider;
use Odiseo\SyliusShoppingAssistantPlugin\Statistics\StatisticsPeriod;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\OrderPaymentStates;

/** The stage, read from the agent's lines and the cart, as orders are placed, paid and cancelled. */
final class ConversationFunnelTest extends IntegrationTestCase
{
    public function testTheStageFollowsTheOrderFromCartToAwaitingPaymentToPurchased(): void
    {
        $sessionId = $this->startSession();
        $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt');
        self::assertSame(ConversationStage::Carted, $this->conversation($sessionId)->getStage());

        $order = $this->cartOf($sessionId);
        $this->place($order);
        self::assertSame(ConversationStage::AwaitingPayment, $this->conversation($sessionId)->getStage());

        $this->place($this->cartOf($sessionId), OrderPaymentStates::STATE_PAID);
        self::assertSame(ConversationStage::Ordered, $this->conversation($sessionId)->getStage());

        $cancelled = $this->cartOf($sessionId);
        $cancelled->setState(OrderInterface::STATE_CANCELLED);
        $this->entityManager()->flush();
        self::assertSame(ConversationStage::Carted, $this->conversation($sessionId)->getStage(), 'a cancelled order is not a sale');
    }

    /** An unpaid order, then the agent fills a new cart: the order still counts. */
    public function testANewCartDoesNotHideTheOrderAwaitingPayment(): void
    {
        $sessionId = $this->startSession();
        $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt');
        $order = $this->cartOf($sessionId);
        $this->place($order);

        $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt');

        $conversation = $this->conversation($sessionId);
        self::assertNotSame($order->getId(), $conversation->getOrder()?->getId(), 'the conversation follows the new cart');
        self::assertSame(ConversationStage::AwaitingPayment, $conversation->getStage());
        self::assertSame([(string) $order->getNumber()], $conversation->getOrderNumbers());

        $paid = $this->entityManager()->getRepository(OrderInterface::class)->find($order->getId());
        self::assertInstanceOf(OrderInterface::class, $paid);
        $paid->setPaymentState(OrderPaymentStates::STATE_PAID);
        $this->entityManager()->flush();
        self::assertSame(ConversationStage::Ordered, $this->conversation($sessionId)->getStage());
    }

    public function testAnOrderWithoutTheAgentsLineIsNotItsSale(): void
    {
        $sessionId = $this->startSession();
        $agentVariant = $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt');
        $cart = $this->cartOf($sessionId);
        $this->customerSetsQuantity($cart, $this->variantOf('Quantum_Pulse_T_Shirt'), 1);
        $this->customerSetsQuantity($this->cartOf($sessionId), $agentVariant, 0);

        $this->place($this->cartOf($sessionId), OrderPaymentStates::STATE_PAID);

        self::assertSame(ConversationStage::Carted, $this->conversation($sessionId)->getStage());
        self::assertSame([], $this->statistics()->sales);
    }

    /** PHP and DQL say the same: each conversation is found by its stage's condition, and only by it. */
    public function testTheGridConditionAgreesWithTheStage(): void
    {
        $browsing = $this->startSession();
        $this->chatOnly($browsing);

        $carted = $this->startSession();
        $this->addByChat($carted, 'Ethereal_Drift_T_Shirt');

        $awaiting = $this->startSession();
        $this->addByChat($awaiting, 'Ethereal_Drift_T_Shirt');
        $this->place($this->cartOf($awaiting));

        $ordered = $this->startSession();
        $this->addByChat($ordered, 'Ethereal_Drift_T_Shirt');
        $this->place($this->cartOf($ordered), OrderPaymentStates::STATE_PARTIALLY_REFUNDED);

        $expected = [
            $browsing => ConversationStage::Browsing,
            $carted => ConversationStage::Carted,
            $awaiting => ConversationStage::AwaitingPayment,
            $ordered => ConversationStage::Ordered,
        ];
        foreach ($expected as $sessionId => $stage) {
            self::assertSame($stage, $this->conversation($sessionId)->getStage(), $sessionId);
        }

        $this->entityManager()->clear();
        foreach (ConversationStage::cases() as $stage) {
            /** @var list<string> $found */
            $found = $this->entityManager()->createQueryBuilder()
                ->select('o.sessionId')
                ->from(AgentConversationInterface::class, 'o')
                ->where('o.sessionId IN (:sessions)')
                ->andWhere($stage->condition('o', AgentOrderItemInterface::class))
                ->setParameter('sessions', array_keys($expected))
                ->getQuery()
                ->getSingleColumnResult();

            self::assertSame(array_keys(array_filter($expected, static fn (ConversationStage $s): bool => $s === $stage)), $found, $stage->value);
        }
    }

    public function testTheStatisticsCountTheStagesAndCreditTheAgentsUnits(): void
    {
        $before = $this->statistics();

        $awaiting = $this->startSession();
        $this->addByChat($awaiting, 'Ethereal_Drift_T_Shirt');
        $this->place($this->cartOf($awaiting));

        $ordered = $this->startSession();
        $variant = $this->addByChat($ordered, 'Ethereal_Drift_T_Shirt');
        $cart = $this->cartOf($ordered);
        // The customer adds one more of the same line and another product: neither is the agent's.
        $this->customerSetsQuantity($cart, $variant, 2);
        $this->customerSetsQuantity($this->cartOf($ordered), $this->variantOf('Quantum_Pulse_T_Shirt'), 1);
        $order = $this->cartOf($ordered);
        $this->place($order, OrderPaymentStates::STATE_PAID);

        $after = $this->statistics();
        self::assertSame($before->conversations + 2, $after->conversations);
        self::assertSame($before->carted + 2, $after->carted);
        self::assertSame($before->awaitingPayment + 1, $after->awaitingPayment);
        self::assertSame($before->ordered + 1, $after->ordered);

        $line = $this->attributed($ordered)[(string) $variant->getCode()];
        $currency = (string) $order->getCurrencyCode();
        self::assertSame(1, $line->creditedUnits());
        self::assertSame(
            ($before->sales[$currency]['revenue'] ?? 0) + $line->creditedTotal(),
            $after->sales[$currency]['revenue'],
            'half the line: the unit the agent added, not the customer\'s nor the other product',
        );
        self::assertLessThan($order->getItemsTotal(), $line->creditedTotal());
        self::assertSame(($before->sales[$currency]['orders'] ?? 0) + 1, $after->sales[$currency]['orders']);
    }

    public function testAnOrderTwoConversationsShareCountsOnce(): void
    {
        $before = $this->statistics();

        $first = $this->startSession();
        $this->addByChat($first, 'Ethereal_Drift_T_Shirt');
        $second = $this->startSession();
        $this->addByChat($second, 'Quantum_Pulse_T_Shirt');
        $order = $this->cartOf($second);
        $this->place($order, OrderPaymentStates::STATE_PAID);

        self::assertSame(ConversationStage::Ordered, $this->conversation($first)->getStage());
        self::assertSame(ConversationStage::Ordered, $this->conversation($second)->getStage());

        $after = $this->statistics();
        $currency = (string) $order->getCurrencyCode();
        self::assertSame(($before->sales[$currency]['orders'] ?? 0) + 1, $after->sales[$currency]['orders']);
        self::assertSame(($before->sales[$currency]['revenue'] ?? 0) + $order->getItemsTotal(), $after->sales[$currency]['revenue'], 'both lines, no shipping');
    }

    private function chatOnly(string $sessionId): void
    {
        $this->script(FakeProvider::text('Hello.'));
        $this->chat($sessionId, 'Hi');
    }

    private function statistics(): ConversationStatistics
    {
        /** @var ConversationStatisticsProvider $provider */
        $provider = static::getContainer()->get('odiseo_shopping_assistant.statistics.provider');
        $this->entityManager()->clear();

        return $provider->provide(StatisticsPeriod::fromQuery('7d', null, null, new \DateTimeImmutable('today')));
    }
}
