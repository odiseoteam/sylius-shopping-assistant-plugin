<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Conversation;

use Doctrine\ORM\EntityManagerInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Context\ShopperContext;
use Odiseo\SyliusShoppingAssistantPlugin\Conversation\Event\GuestConversationsClaimed;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMemoryFactInterface;
use Psr\Log\LoggerInterface;
use Sylius\Bundle\UserBundle\Event\UserEvent;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShopUserInterface;
use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Order\Context\CartNotFoundException;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * On sign-in, the guest's conversations and memory move to the customer, as Sylius does with
 * the cart. The widget keeps the same session and the admin shows it with the customer. A
 * GuestConversationsClaimed event lets other packages move what they keep for the guest.
 *
 * If sign-in switches the cart (Sylius prefers the customer's latest over the session's),
 * conversations on an open cart follow the active one; placed orders are left alone.
 *
 * Plain UPDATEs, so a conversation with a running turn keeps its version. When a memory fact
 * exists on both sides, the newest wins.
 */
final class GuestConversationClaimer
{
    /**
     * @param class-string<AgentConversationInterface> $conversationClass
     * @param class-string<AgentMemoryFactInterface>   $memoryFactClass
     * @param class-string<OrderInterface>             $orderClass
     */
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RequestStack $requestStack,
        private readonly CartContextInterface $cartContext,
        private readonly LoggerInterface $logger,
        private readonly string $conversationClass,
        private readonly string $memoryFactClass,
        private readonly string $orderClass,
        private readonly EventDispatcherInterface $events,
    ) {
    }

    public function onImplicitLogin(UserEvent $event): void
    {
        $this->claim($event->getUser());
    }

    public function onInteractiveLogin(InteractiveLoginEvent $event): void
    {
        $this->claim($event->getAuthenticationToken()->getUser());
    }

    private function claim(mixed $user): void
    {
        $customer = $user instanceof ShopUserInterface ? $user->getCustomer() : null;
        if (!$customer instanceof CustomerInterface || true !== $this->requestStack->getCurrentRequest()?->hasSession()) {
            return;
        }

        // The token survives sign-in: Symfony migrates the session with its attributes.
        $session = $this->requestStack->getSession();
        $token = $session->get(ShopperContext::GUEST_TOKEN_KEY);
        if (!\is_string($token) || '' === $token) {
            return;
        }

        $guest = ShopperContext::guestPrincipal($token);
        $principal = ShopperContext::customerPrincipal($customer);

        try {
            $cart = $this->activeCart();
            $this->em->wrapInTransaction(function () use ($guest, $principal, $customer, $cart): void {
                if (null !== $cart) {
                    $this->followCart($guest, $cart);
                }

                $this->em->createQueryBuilder()
                    ->update($this->conversationClass, 'c')
                    ->set('c.principalId', ':principal')
                    ->set('c.customer', ':customer')
                    ->where('c.principalId = :guest')
                    ->setParameter('principal', $principal)
                    ->setParameter('customer', $customer->getId())
                    ->setParameter('guest', $guest)
                    ->getQuery()
                    ->execute();

                $this->mergeMemory($guest, $principal);
                $this->events->dispatch(new GuestConversationsClaimed($guest, $principal, $customer));
            });
            $session->remove(ShopperContext::GUEST_TOKEN_KEY);
        } catch (\Throwable $failed) {
            // Sign-in must not fail over this; only chat continuity is lost.
            $this->logger->error('the guest conversations could not be claimed', [
                'customer' => $customer->getId(),
                'exception' => $failed,
            ]);
        }
    }

    private function activeCart(): ?OrderInterface
    {
        try {
            $cart = $this->cartContext->getCart();
        } catch (CartNotFoundException) {
            return null;
        }

        return $cart instanceof OrderInterface && null !== $cart->getId() ? $cart : null;
    }

    private function followCart(string $guest, OrderInterface $cart): void
    {
        $open = $this->em->createQueryBuilder()
            ->select('o.id')
            ->from($this->orderClass, 'o')
            ->where('o.state = :cartState');

        $this->em->createQueryBuilder()
            ->update($this->conversationClass, 'c')
            ->set('c.order', ':cart')
            ->where('c.principalId = :guest')
            ->andWhere(\sprintf('c.order IN (%s)', $open->getDQL()))
            ->setParameter('cart', $cart->getId())
            ->setParameter('guest', $guest)
            ->setParameter('cartState', OrderInterface::STATE_CART)
            ->getQuery()
            ->execute();
    }

    private function mergeMemory(string $guest, string $principal): void
    {
        /** @var list<array{id: int, subject: string, factKey: string, updatedAt: \DateTimeImmutable}> $rows */
        $rows = $this->em->createQueryBuilder()
            ->select('f.id', 'f.subject', 'f.factKey', 'f.updatedAt')
            ->from($this->memoryFactClass, 'f')
            ->where('f.subject IN (:subjects)')
            ->setParameter('subjects', [$guest, $principal])
            ->getQuery()
            ->getArrayResult();

        // Per key, keep the newest side; delete the other before moving the guest's facts.
        $latest = [];
        $stale = [];
        foreach ($rows as $row) {
            $current = $latest[$row['factKey']] ?? null;
            if (null === $current) {
                $latest[$row['factKey']] = $row;
            } elseif ($row['updatedAt'] > $current['updatedAt']) {
                $stale[] = $current['id'];
                $latest[$row['factKey']] = $row;
            } else {
                $stale[] = $row['id'];
            }
        }

        if ([] !== $stale) {
            $this->em->createQueryBuilder()
                ->delete($this->memoryFactClass, 'f')
                ->where('f.id IN (:ids)')
                ->setParameter('ids', $stale)
                ->getQuery()
                ->execute();
        }

        $this->em->createQueryBuilder()
            ->update($this->memoryFactClass, 'f')
            ->set('f.subject', ':principal')
            ->where('f.subject = :guest')
            ->setParameter('principal', $principal)
            ->setParameter('guest', $guest)
            ->getQuery()
            ->execute();
    }
}
