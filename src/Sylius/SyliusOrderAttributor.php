<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Doctrine\ORM\EntityManagerInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Port\OrderAttributor;
use Psr\Log\LoggerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Order\Context\CartNotFoundException;

/**
 * Links the conversation to the session cart. Runs on every add, not just the first: if someone
 * comes back in another conversation on the same cart, both are linked and credit is decided on
 * read (the last one to touch it).
 *
 * A plain UPDATE, so the conversation's version doesn't change; otherwise the turn's save,
 * which checks it, would fail and the turn would be lost. The order is written when Sylius
 * flushes the cart, whatever happens to the turn.
 *
 * A failure here must not break the turn: the sale happened, only the report is lost.
 */
final class SyliusOrderAttributor implements OrderAttributor
{
    /** @param class-string<AgentConversationInterface> $conversationClass */
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CartContextInterface $cartContext,
        private readonly LoggerInterface $logger,
        private readonly string $conversationClass,
    ) {
    }

    public function attributeCart(string $sessionId): void
    {
        try {
            $cart = $this->cartContext->getCart();
            if (!$cart instanceof OrderInterface || null === $cart->getId()) {
                return;
            }

            $this->em->createQueryBuilder()
                ->update($this->conversationClass, 'c')
                ->set('c.order', ':order')
                ->where('c.sessionId = :session')
                ->setParameter('order', $cart->getId())
                ->setParameter('session', $sessionId)
                ->getQuery()
                ->execute();
        } catch (CartNotFoundException) {
            // No cart, nothing to attribute.
        } catch (\Throwable $failed) {
            $this->logger->error('the cart could not be attributed to the conversation', [
                'session' => $sessionId,
                'exception' => $failed,
            ]);
        }
    }
}
