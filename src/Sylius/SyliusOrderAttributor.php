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
 * Ata la conversación al carrito de la sesión. Se llama en cada alta, no sólo en la primera:
 * si la persona vuelve con otra conversación sobre el mismo carrito, las dos quedan atadas y
 * el crédito se decide al leer (la última que lo tocó), no al escribir.
 *
 * Es un UPDATE directo y no un cambio a la entidad: así no sube la versión de la conversación,
 * que el guardado del turno compara al final. Si subiera, ese guardado fallaría y el turno se
 * perdería del historial. El pedido se escribe cuando Sylius confirma el carrito, pase lo que
 * pase con el turno.
 *
 * Un fallo acá no puede tumbar el turno: la venta ya ocurrió, lo que se pierde es el reporte.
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
            // Sin carrito no hay nada que atribuir.
        } catch (\Throwable $failed) {
            $this->logger->error('the cart could not be attributed to the conversation', [
                'session' => $sessionId,
                'exception' => $failed,
            ]);
        }
    }
}
