<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentOrderItemInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Repository\AgentConversationRepository;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Order\Remover\ExpiredCartsRemoverInterface;

/** The lines the agent put units into, as the cart changes under them. */
final class OrderAttributionTest extends IntegrationTestCase
{
    public function testAnAddInTheChatRecordsTheLineWithItsUnits(): void
    {
        $sessionId = $this->startSession();
        $variant = $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt', 2);

        $lines = $this->attributed($sessionId);
        self::assertSame([(string) $variant->getCode()], array_keys($lines));
        self::assertSame(2, $lines[(string) $variant->getCode()]->getUnits());
        self::assertSame($this->cartOf($sessionId)->getId(), $lines[(string) $variant->getCode()]->getOrderItem()?->getOrder()?->getId());
    }

    /** The cart is saved before the turn streams, so the next turn finds it. */
    public function testTheCartTheAgentStartedIsTheOneTheNextTurnSees(): void
    {
        $sessionId = $this->startSession();
        $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt');
        $cart = $this->cartOf($sessionId)->getId();

        $this->addByChat($sessionId, 'Quantum_Pulse_T_Shirt');

        self::assertSame($cart, $this->cartOf($sessionId)->getId());
        self::assertCount(2, $this->cartOf($sessionId)->getItems());
        self::assertCount(2, $this->attributed($sessionId));
    }

    public function testAnAddOnTheCustomersLineCreditsOnlyWhatTheAgentAdded(): void
    {
        $sessionId = $this->startSession();
        $this->addByChat($sessionId, 'Quantum_Pulse_T_Shirt');
        $variant = $this->variantOf('Ethereal_Drift_T_Shirt');
        $this->customerSetsQuantity($this->cartOf($sessionId), $variant, 2);
        self::assertArrayNotHasKey((string) $variant->getCode(), $this->attributed($sessionId), 'the customer\'s own line is not credited');

        $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt');

        $line = $this->attributed($sessionId)[(string) $variant->getCode()];
        self::assertSame(1, $line->getUnits());
        self::assertSame(3, $line->getOrderItem()?->getQuantity());
    }

    public function testRaisingTheQuantityInTheChatCreditsTheDifference(): void
    {
        $sessionId = $this->startSession();
        $variant = $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt');

        $this->script(
            FakeProvider::toolCall('update_cart_item', ['product_id' => (string) $variant->getCode(), 'quantity' => 3], 'tu-1'),
            FakeProvider::text('Three now.'),
        );
        $this->chat($sessionId, 'Make it three');

        self::assertSame(3, $this->attributed($sessionId)[(string) $variant->getCode()]->getUnits());
    }

    public function testTheCustomerLoweringTheQuantityLeavesWhatTheLineStillHolds(): void
    {
        $sessionId = $this->startSession();
        $variant = $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt', 3);

        $this->customerSetsQuantity($this->cartOf($sessionId), $variant, 1);

        $line = $this->attributed($sessionId)[(string) $variant->getCode()];
        self::assertSame(3, $line->getUnits(), 'what the agent added stays written');
        self::assertSame(1, $line->creditedUnits(), 'only what is left is credited');
        self::assertSame($line->getOrderItem()?->getTotal(), $line->creditedTotal());
    }

    public function testTheAgentRemovingTheLineDropsTheCredit(): void
    {
        $sessionId = $this->startSession();
        $variant = $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt');

        $this->script(
            FakeProvider::toolCall('remove_from_cart', ['product_id' => (string) $variant->getCode()], 'tu-1'),
            FakeProvider::text('Removed.'),
        );
        $this->chat($sessionId, 'Take it out');

        self::assertSame([], $this->attributed($sessionId));
    }

    public function testTheCustomerRemovingTheLineDropsTheCredit(): void
    {
        $sessionId = $this->startSession();
        $variant = $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt');

        $this->customerSetsQuantity($this->cartOf($sessionId), $variant, 0);

        self::assertSame([], $this->attributed($sessionId));
    }

    public function testTheLastConversationToTouchALineTakesIt(): void
    {
        $first = $this->startSession();
        $variant = $this->addByChat($first, 'Ethereal_Drift_T_Shirt');
        $second = $this->startSession();
        $this->addByChat($second, 'Ethereal_Drift_T_Shirt');

        self::assertSame([], $this->attributed($first));
        $line = $this->attributed($second)[(string) $variant->getCode()];
        self::assertSame(2, $line->getUnits(), 'the units the first one added go with the line');

        /** @var AgentConversationRepository $repository */
        $repository = static::getContainer()->get('odiseo_shopping_assistant.repository.conversation');
        self::assertSame($second, $repository->findCreditedFor(Scalar::int($this->cartOf($second)->getId()))?->getSessionId());
    }

    public function testDeletingTheConversationDropsItsLinesAndKeepsTheOrder(): void
    {
        $sessionId = $this->startSession();
        $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt');
        $orderId = $this->cartOf($sessionId)->getId();

        $this->entityManager()->createQueryBuilder()
            ->delete(AgentConversationInterface::class, 'c')
            ->where('c.sessionId = :session')
            ->setParameter('session', $sessionId)
            ->getQuery()
            ->execute();

        self::assertSame(0, $this->lineCount());
        self::assertNotNull($this->entityManager()->getRepository(OrderInterface::class)->find($orderId));
    }

    public function testAnExpiredCartTakesItsLinesWithIt(): void
    {
        $sessionId = $this->startSession();
        $this->addByChat($sessionId, 'Ethereal_Drift_T_Shirt');
        $cart = $this->cartOf($sessionId);
        $cart->setUpdatedAt(new \DateTime('-1 year'));
        $this->entityManager()->flush();
        $this->entityManager()->getConnection()->executeStatement('UPDATE sylius_order SET updated_at = ? WHERE id = ?', [(new \DateTime('-1 year'))->format('Y-m-d H:i:s'), $cart->getId()]);

        /** @var ExpiredCartsRemoverInterface $remover */
        $remover = static::getContainer()->get('sylius.remover.expired_carts');
        $remover->remove();

        self::assertSame(0, $this->lineCount());
        self::assertNull($this->conversation($sessionId)->getOrder());
    }

    private function lineCount(): int
    {
        $this->entityManager()->clear();

        return \count($this->entityManager()->getRepository(AgentOrderItemInterface::class)->findAll());
    }
}
