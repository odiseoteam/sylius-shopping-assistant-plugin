<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Doctrine\ORM\EntityManagerInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMemoryFactInterface;
use Psr\Log\LoggerInterface;
use Sylius\Bundle\UserBundle\Event\UserEvent;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\ShopUserInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;

/**
 * Al loguearse, lo que el invitado habló con el agente pasa al cliente: sus conversaciones y su
 * memoria. El widget sigue en la misma sesión y el admin la ve con su cliente. Es lo mismo que
 * hace Sylius con el carrito.
 *
 * Son UPDATE directos para no subir la versión de una conversación que tenga un turno en curso.
 * Si un hecho de memoria ya existe en los dos lados, queda el más reciente.
 */
final class GuestConversationClaimer
{
    /**
     * @param class-string<AgentConversationInterface> $conversationClass
     * @param class-string<AgentMemoryFactInterface>   $memoryFactClass
     */
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RequestStack $requestStack,
        private readonly LoggerInterface $logger,
        private readonly string $conversationClass,
        private readonly string $memoryFactClass,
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

        // El token sobrevive al login: Symfony migra la sesión conservando sus atributos.
        $session = $this->requestStack->getSession();
        $token = $session->get(SyliusShopperContext::GUEST_TOKEN_KEY);
        if (!\is_string($token) || '' === $token) {
            return;
        }

        $guest = SyliusShopperContext::guestPrincipal($token);
        $principal = SyliusShopperContext::customerPrincipal($customer);

        try {
            $this->em->wrapInTransaction(function () use ($guest, $principal, $customer): void {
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
            });
            $session->remove(SyliusShopperContext::GUEST_TOKEN_KEY);
        } catch (\Throwable $failed) {
            // El login no puede fallar por esto: lo que se pierde es la continuidad del chat.
            $this->logger->error('the guest conversations could not be claimed', [
                'customer' => $customer->getId(),
                'exception' => $failed,
            ]);
        }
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

        // Por clave, el más reciente de cada lado; el otro se borra antes de mover los del invitado.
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
