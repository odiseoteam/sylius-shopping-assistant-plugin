<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Cart;

use Doctrine\ORM\EntityManagerInterface;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Catalog\ProductMapper;
use Odiseo\SyliusShoppingAssistantPlugin\Exception\UnavailableException;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Cart;
use Odiseo\SyliusShoppingAssistantPlugin\Model\CartLine;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Sylius\Component\Core\Repository\ProductVariantRepositoryInterface;
use Sylius\Component\Core\Storage\CartStorageInterface;
use Sylius\Component\Inventory\Checker\AvailabilityCheckerInterface;
use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Order\Modifier\OrderItemQuantityModifierInterface;
use Sylius\Component\Order\Modifier\OrderModifierInterface;
use Sylius\Component\Order\Processor\OrderProcessorInterface;
use Sylius\Component\Product\Model\ProductOptionValueInterface;
use Sylius\Component\Resource\Factory\FactoryInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * The agent's cart is the shop's cart: `CartContext` resolves it from the PHP session (guest)
 * or the signed-in customer, and writes use the same modifiers as the shop's "Add to cart".
 */
final class CartOperator implements CartOperatorInterface
{
    /**
     * @param ProductRepositoryInterface<ProductInterface>               $products
     * @param ProductVariantRepositoryInterface<ProductVariantInterface> $variants
     */
    public function __construct(
        private readonly CartContextInterface $cartContext,
        private readonly CartStorageInterface $cartStorage,
        private readonly ProductRepositoryInterface $products,
        private readonly ProductVariantRepositoryInterface $variants,
        private readonly FactoryInterface $cartItemFactory,
        private readonly OrderItemQuantityModifierInterface $quantityModifier,
        private readonly OrderModifierInterface $orderModifier,
        private readonly OrderProcessorInterface $orderProcessor,
        private readonly AvailabilityCheckerInterface $availability,
        private readonly EntityManagerInterface $entityManager,
        private readonly ProductMapper $mapper,
        private readonly RouterInterface $router,
        private readonly string $checkoutRoute,
    ) {
    }

    public function cart(): Cart
    {
        return $this->map($this->order());
    }

    public function ensureCart(): void
    {
        $order = $this->order();
        if (null !== $order->getId()) {
            return;
        }

        $this->entityManager->persist($order);
        $this->entityManager->flush();
        if (null !== $order->getChannel()) {
            $this->cartStorage->setForChannel($order->getChannel(), $order);
        }
    }

    public function add(string $productId, int $quantity): Cart
    {
        $variant = $this->purchasableVariant($productId);
        $order = $this->order();

        $existing = $this->line($order, $variant);
        $wanted = $quantity + ($existing?->getQuantity() ?? 0);
        if (!$this->availability->isStockSufficient($variant, $wanted)) {
            throw new UnavailableException($this->soldOutMessage($variant, $wanted));
        }

        /** @var OrderItemInterface $item */
        $item = $this->cartItemFactory->createNew();
        $item->setVariant($variant);
        $this->quantityModifier->modify($item, $quantity);
        $this->orderModifier->addToOrder($order, $item);

        return $this->persist($order);
    }

    public function updateQuantity(string $productId, int $quantity): Cart
    {
        $order = $this->order();
        $item = $this->lineByProductId($order, $productId);
        if (null === $item) {
            return $this->map($order);
        }

        $variant = $item->getVariant();
        if (null !== $variant && !$this->availability->isStockSufficient($variant, $quantity)) {
            throw new UnavailableException($this->soldOutMessage($variant, $quantity));
        }

        $this->quantityModifier->modify($item, $quantity);
        $this->orderProcessor->process($order);

        return $this->persist($order);
    }

    public function remove(string $productId): Cart
    {
        $order = $this->order();
        $item = $this->lineByProductId($order, $productId);
        if (null === $item) {
            return $this->map($order);
        }

        $this->orderModifier->removeFromOrder($order, $item);

        return $this->persist($order);
    }

    public function checkoutUrl(): string
    {
        return $this->router->generate($this->checkoutRoute);
    }

    private function order(): OrderInterface
    {
        /** @var OrderInterface $order */
        $order = $this->cartContext->getCart();

        return $order;
    }

    private function persist(OrderInterface $order): Cart
    {
        $isNew = null === $order->getId();
        $this->entityManager->persist($order);
        $this->entityManager->flush();
        if ($isNew && null !== $order->getChannel()) {
            $this->cartStorage->setForChannel($order->getChannel(), $order);
        }

        return $this->map($order);
    }

    /**
     * The model's id is an effectively simple product's code or a variant's; a family can't be
     * bought as such (the options gate stops it before this point).
     */
    private function purchasableVariant(string $productId): ProductVariantInterface
    {
        $product = $this->products->findOneByCode($productId);
        if ($product instanceof ProductInterface) {
            $variants = $this->mapper->enabledVariants($product);
            if (!$this->mapper->isEffectivelySimple($product)) {
                // Imported catalogs often give a variant the product's code; that id names the
                // variant, not the family.
                foreach ($variants as $variant) {
                    if ($variant->getCode() === $productId) {
                        return $variant;
                    }
                }

                throw new UnavailableException(\sprintf('%s has options; add one of its variants instead', $productId));
            }
            $variant = $variants[0] ?? null;
            if (null === $variant) {
                throw new UnavailableException(\sprintf('%s is not sold in this channel', $productId));
            }

            return $variant;
        }

        $variant = $this->variants->findOneBy(['code' => $productId]);
        if (!$variant instanceof ProductVariantInterface || !$variant->isEnabled()) {
            throw new UnavailableException(\sprintf('%s does not exist', $productId));
        }

        return $variant;
    }

    private function soldOutMessage(ProductVariantInterface $variant, int $wanted): string
    {
        $onHand = $variant->isTracked() ? max(0, (int) $variant->getOnHand() - (int) $variant->getOnHold()) : null;
        $text = \sprintf('%s is not available in quantity %d', (string) $variant->getCode(), $wanted);
        if (null !== $onHand) {
            $text .= \sprintf(' (%d in stock)', $onHand);
        }

        /** @var ProductInterface $product */
        $product = $variant->getProduct();
        if (!$product->isSimple()) {
            $siblings = [];
            foreach ($this->mapper->enabledVariants($product) as $sibling) {
                if ($sibling !== $variant && $this->availability->isStockAvailable($sibling)) {
                    $siblings[] = (string) $sibling->getCode();
                }
            }
            if ([] !== $siblings) {
                $text .= '; in stock: ' . implode(', ', \array_slice($siblings, 0, 8));
            }
        }

        return $text;
    }

    private function line(OrderInterface $order, ProductVariantInterface $variant): ?OrderItemInterface
    {
        /** @var OrderItemInterface $item */
        foreach ($order->getItems() as $item) {
            if ($item->getVariant() === $variant) {
                return $item;
            }
        }

        return null;
    }

    private function lineByProductId(OrderInterface $order, string $productId): ?OrderItemInterface
    {
        /** @var OrderItemInterface $item */
        foreach ($order->getItems() as $item) {
            if ($this->lineId($item) === $productId) {
                return $item;
            }
        }

        return null;
    }

    /** A line's id is the record that bought it: the product if effectively simple, otherwise the variant. */
    private function lineId(OrderItemInterface $item): string
    {
        $variant = $item->getVariant();
        $product = $variant?->getProduct();
        if ($product instanceof ProductInterface && $this->mapper->isEffectivelySimple($product)) {
            return (string) $product->getCode();
        }

        return (string) $variant?->getCode();
    }

    private function map(OrderInterface $order): Cart
    {
        $locale = $this->mapper->locale();
        $lines = [];
        /** @var OrderItemInterface $item */
        foreach ($order->getItems() as $item) {
            $variant = $item->getVariant();
            $product = $variant?->getProduct();
            $optionValues = [];
            if (null !== $variant) {
                /** @var ProductOptionValueInterface $value */
                foreach ($variant->getOptionValues() as $value) {
                    $optionValues[(string) $value->getOption()?->getTranslation($locale)->getName()] = (string) $value->getTranslation($locale)->getValue();
                }
            }
            $effectivelySimple = $product instanceof ProductInterface && $this->mapper->isEffectivelySimple($product);

            $lines[] = new CartLine(
                productId: $this->lineId($item),
                title: (string) $item->getProductName() . (!$effectivelySimple && null !== $item->getVariantName() ? ' — ' . $item->getVariantName() : ''),
                unitPrice: $item->getUnitPrice() / 100,
                quantity: $item->getQuantity(),
                lineTotal: $item->getTotal() / 100,
                imageUrl: $product instanceof ProductInterface ? $this->mapper->summary($product)->imageUrl : null,
                optionValues: $optionValues,
                variantOf: $effectivelySimple ? null : (string) $product?->getCode(),
                variantCode: $variant?->getCode(),
            );
        }

        return new Cart(
            lines: $lines,
            currency: (string) $order->getCurrencyCode(),
            itemsTotal: $order->getItemsTotal() / 100,
            shippingTotal: $order->getShippingTotal() / 100,
            promotionTotal: $order->getOrderPromotionTotal() / 100,
            total: $order->getTotal() / 100,
            id: Scalar::nullableString($order->getId()),
        );
    }
}
