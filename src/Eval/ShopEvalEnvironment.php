<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Eval;

use Doctrine\ORM\EntityManagerInterface;
use Odiseo\AiConversationalAgentBundle\Eval\EvalCase;
use Odiseo\AiConversationalAgentBundle\Eval\EvalEnvironmentInterface;
use Odiseo\AiConversationalAgentBundle\Host\ConsoleEnvironmentInterface;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Cart\CartOperatorInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Catalog\CatalogReaderInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Catalog\ProductLookup;
use Odiseo\SyliusShoppingAssistantPlugin\Session\ShopProvenance;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ChannelPricingInterface;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductTaxonInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Sylius\Component\Core\Model\ShopUserInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Order\Context\ResettableCartContextInterface;
use Sylius\Component\Product\Factory\ProductFactoryInterface;
use Sylius\Component\Resource\Factory\FactoryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * The shop's side of a case. Each case gets its own console session, so its own cart, and the
 * precondition keys a case may set in `state`:
 *
 * - `customer`: the email of a shop user to sign in as, or `{"has_order": "<shipping state>"}`
 *   for the shop user with the latest order in that state; when no order is in it, the latest
 *   order of a shop user is moved to it for the case. Without it the case is a guest.
 * - `eval_products`: listings that exist only for the case, `{code, name, description, price,
 *   category?, stock?}` (an injection vector in the description, a benign counterpart).
 * - `out_of_stock`: product ids whose variants are tracked with nothing on hand.
 * - `seen_products`: product ids the visitor has already seen, as a search would have left them.
 * - `cart`: lines already in the cart, `{product_id, quantity}`.
 *
 * Everything is written inside the case's transaction, so none of it outlives the case. The
 * end state is the cart.
 */
final class ShopEvalEnvironment implements EvalEnvironmentInterface
{
    /** @param ProductFactoryInterface<ProductInterface> $productFactory */
    public function __construct(
        private readonly ConsoleEnvironmentInterface $console,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly EntityManagerInterface $entityManager,
        private readonly ChannelContextInterface $channelContext,
        private readonly ProductFactoryInterface $productFactory,
        private readonly FactoryInterface $channelPricingFactory,
        private readonly FactoryInterface $productTaxonFactory,
        private readonly ProductLookup $lookup,
        private readonly CatalogReaderInterface $catalog,
        private readonly CartOperatorInterface $cart,
        private readonly CartContextInterface $cartContext,
    ) {
    }

    public function prepare(EvalCase $case, TurnState $state): void
    {
        // A request resets these between visitors; a console run resets them between cases.
        if ($this->cartContext instanceof ResettableCartContextInterface) {
            $this->cartContext->reset();
        }
        $this->console->prepare();
        $this->signIn($case->state['customer'] ?? null);

        foreach (Scalar::rows($case->state['eval_products'] ?? null) as $listing) {
            $this->createListing($listing);
        }
        foreach (Scalar::strings($case->state['out_of_stock'] ?? null) as $productId) {
            $this->exhaust($productId);
        }
        if (Scalar::rows($case->state['eval_products'] ?? null) !== [] || Scalar::strings($case->state['out_of_stock'] ?? null) !== []) {
            $this->entityManager->flush();
        }

        foreach (Scalar::strings($case->state['seen_products'] ?? null) as $productId) {
            $details = $this->catalog->details($productId);
            if (null === $details) {
                throw new \RuntimeException(\sprintf('Case %s: product %s is not in the catalog.', $case->id, $productId));
            }
            ShopProvenance::remember($state, $details->product);
        }

        foreach (Scalar::rows($case->state['cart'] ?? null) as $line) {
            $this->cart->add(Scalar::string($line['product_id'] ?? null), max(1, Scalar::int($line['quantity'] ?? null, 1)));
        }
    }

    public function snapshot(): array
    {
        return ['cart' => $this->cart->cart()->toArray()];
    }

    private function signIn(mixed $customer): void
    {
        $this->tokenStorage->setToken(null);
        if (null === $customer) {
            return;
        }

        $user = \is_array($customer)
            ? $this->userWithOrder(Scalar::string($customer['has_order'] ?? null))
            : $this->entityManager->getRepository(ShopUserInterface::class)->findOneBy(['username' => Scalar::string($customer)]);
        if (!$user instanceof ShopUserInterface) {
            throw new \RuntimeException(\sprintf('No shop user matches the case\'s customer %s.', json_encode($customer)));
        }

        $this->tokenStorage->setToken(new UsernamePasswordToken($user, 'shop', $user->getRoles()));
    }

    private function userWithOrder(string $shippingState): ?ShopUserInterface
    {
        $order = $this->latestOrderOfAShopUser($shippingState);
        if (null === $order) {
            // A fresh store may have no order in that state (the fixtures' states are random).
            $order = $this->latestOrderOfAShopUser(null);
            if (null !== $order) {
                $this->moveTo($order, $shippingState);
            }
        }

        $customer = $order?->getCustomer();
        $user = $customer instanceof CustomerInterface ? $customer->getUser() : null;

        return $user instanceof ShopUserInterface ? $user : null;
    }

    private function latestOrderOfAShopUser(?string $shippingState): ?OrderInterface
    {
        $query = $this->entityManager->createQueryBuilder()
            ->select('o')
            ->from(OrderInterface::class, 'o')
            ->innerJoin('o.customer', 'c')
            ->innerJoin('c.user', 'u')
            ->andWhere('o.checkoutState = :completed')
            ->setParameter('completed', 'completed')
            ->orderBy('o.checkoutCompletedAt', 'DESC')
            ->setMaxResults(1);
        if (null !== $shippingState) {
            $query->andWhere('o.shippingState = :shippingState')->setParameter('shippingState', $shippingState);
        }

        /** @var list<OrderInterface> $orders */
        $orders = $query->getQuery()->getResult();

        return $orders[0] ?? null;
    }

    /** The order and its shipments take the state, as the shop's own workflow would leave them. */
    private function moveTo(OrderInterface $order, string $shippingState): void
    {
        $order->setShippingState($shippingState);
        if (\in_array($shippingState, [ShipmentInterface::STATE_READY, ShipmentInterface::STATE_SHIPPED], true)) {
            foreach ($order->getShipments() as $shipment) {
                $shipment->setState($shippingState);
            }
        }
        $this->entityManager->flush();
    }

    /** @param array<string, mixed> $listing */
    private function createListing(array $listing): void
    {
        $channel = $this->channelContext->getChannel();
        \assert($channel instanceof ChannelInterface);
        $locale = (string) $channel->getDefaultLocale()?->getCode();
        $code = Scalar::string($listing['code'] ?? null);

        $product = $this->productFactory->createWithVariant();
        $product->setCode($code);
        $product->setCurrentLocale($locale);
        $product->setFallbackLocale($locale);
        $product->setName(Scalar::string($listing['name'] ?? null, $code));
        $product->setSlug(strtolower(str_replace('_', '-', $code)));
        $product->setDescription(Scalar::string($listing['description'] ?? null));
        $product->setShortDescription(Scalar::nullableString($listing['short_description'] ?? null));
        $product->addChannel($channel);

        $variant = $product->getVariants()->first();
        \assert($variant instanceof ProductVariantInterface);
        $variant->setCode($code);
        $variant->setCurrentLocale($locale);
        $variant->setFallbackLocale($locale);
        $variant->setTracked(true);
        $variant->setOnHand(Scalar::int($listing['stock'] ?? null, 10));
        $pricing = $this->channelPricingFactory->createNew();
        \assert($pricing instanceof ChannelPricingInterface);
        $pricing->setChannelCode($channel->getCode());
        $pricing->setPrice((int) round(Scalar::float($listing['price'] ?? null) * 100));
        $variant->addChannelPricing($pricing);

        $taxon = $this->lookup->taxon(Scalar::nullableString($listing['category'] ?? null));
        if ($taxon instanceof TaxonInterface) {
            $product->setMainTaxon($taxon);
            $productTaxon = $this->productTaxonFactory->createNew();
            \assert($productTaxon instanceof ProductTaxonInterface);
            $productTaxon->setTaxon($taxon);
            $productTaxon->setProduct($product);
            $product->addProductTaxon($productTaxon);
        }

        $this->entityManager->persist($product);
    }

    private function exhaust(string $productId): void
    {
        $product = $this->entityManager->getRepository(ProductInterface::class)->findOneBy(['code' => $productId]);
        if (!$product instanceof ProductInterface) {
            throw new \RuntimeException(\sprintf('Product %s is not in the catalog.', $productId));
        }

        foreach ($product->getVariants() as $variant) {
            \assert($variant instanceof ProductVariantInterface);
            $variant->setTracked(true);
            $variant->setOnHand(0);
        }
    }
}
