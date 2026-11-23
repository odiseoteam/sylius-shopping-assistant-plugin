<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Double;

use Odiseo\SyliusShoppingAssistantPlugin\Cart\CartOperatorInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Catalog\CatalogReaderInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Context\ShopperContextInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Exception\SignInRequiredException;
use Odiseo\SyliusShoppingAssistantPlugin\Exception\UnavailableException;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Cart;
use Odiseo\SyliusShoppingAssistantPlugin\Model\CartLine;
use Odiseo\SyliusShoppingAssistantPlugin\Model\FulfillmentOption;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Order;
use Odiseo\SyliusShoppingAssistantPlugin\Model\OrderLine;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Product;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ProductDetails;
use Odiseo\SyliusShoppingAssistantPlugin\Model\SearchFilters;
use Odiseo\SyliusShoppingAssistantPlugin\Model\SearchResult;
use Odiseo\SyliusShoppingAssistantPlugin\Order\OrderAttributorInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Order\OrderReaderInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Shipping\FulfillmentReaderInterface;
use Sylius\Component\Core\Model\CustomerInterface;

/**
 * The five ports over a small in-memory catalog: a simple product, a family with two variants
 * (one out of stock) and an order.
 */
final class InMemoryStorefront implements CatalogReaderInterface, CartOperatorInterface, OrderReaderInterface, FulfillmentReaderInterface, ShopperContextInterface, OrderAttributorInterface
{
    /** @var array<string, Product> */
    public array $products = [];

    /** @var array<string, int> */
    public array $stock = [];

    /** @var array<string, int> */
    public array $cartLines = [];

    public bool $guest = true;

    public function __construct()
    {
        $this->products['TRAIN01'] = new Product('TRAIN01', 'Wooden train', 12500.0, 'ARS', category: 'Toys', imageUrl: '/img/train.jpg', url: '/products/train');
        $this->products['6VAL24'] = new Product('6VAL24', 'Christmas bauble set', 8000.0, 'ARS', category: 'Christmas', options: ['Color' => ['Gold', 'Silver']]);
        $this->products['6VAL24_GOLD'] = new Product('6VAL24_GOLD', 'Christmas bauble set — Gold', 8000.0, 'ARS', optionValues: ['Color' => 'Gold'], variantOf: '6VAL24');
        $this->products['6VAL24_SILVER'] = new Product('6VAL24_SILVER', 'Christmas bauble set — Silver', 8500.0, 'ARS', inStock: false, optionValues: ['Color' => 'Silver'], variantOf: '6VAL24');
        $this->stock = ['TRAIN01' => 10, '6VAL24_GOLD' => 3, '6VAL24_SILVER' => 0];
    }

    public function search(string $query, SearchFilters $filters, int $limit): SearchResult
    {
        $hits = [];
        foreach ($this->products as $product) {
            if (null !== $product->variantOf) {
                continue;
            }
            if ('' === $query || str_contains(mb_strtolower($product->title), mb_strtolower($query))) {
                $hits[] = $product;
            }
        }

        return new SearchResult(\array_slice($hits, 0, $limit), \count($hits));
    }

    public function details(string $productId): ?ProductDetails
    {
        $product = $this->products[$productId] ?? null;
        if (null === $product) {
            return null;
        }
        $variants = array_values(array_filter($this->products, static fn (Product $p): bool => $p->variantOf === $productId));

        return new ProductDetails($product, 'Long description.', ['Material' => 'wood'], $variants);
    }

    public function rootCategories(): array
    {
        return ['Toys', 'Christmas'];
    }

    public function cart(): Cart
    {
        $lines = [];
        $total = 0.0;
        foreach ($this->cartLines as $id => $qty) {
            $product = $this->products[$id];
            $lines[] = new CartLine($id, $product->title, $product->price, $qty, $product->price * $qty, optionValues: $product->optionValues, variantOf: $product->variantOf, variantCode: $id);
            $total += $product->price * $qty;
        }

        return new Cart($lines, 'ARS', $total, 0.0, 0.0, $total);
    }

    public function ensureCart(): void
    {
    }

    public function add(string $productId, int $quantity): Cart
    {
        $wanted = $quantity + ($this->cartLines[$productId] ?? 0);
        if (($this->stock[$productId] ?? 0) < $wanted) {
            throw new UnavailableException(\sprintf('%s is not available in quantity %d; in stock: 6VAL24_GOLD', $productId, $wanted));
        }
        $this->cartLines[$productId] = $wanted;

        return $this->cart();
    }

    public function updateQuantity(string $productId, int $quantity): Cart
    {
        if (isset($this->cartLines[$productId])) {
            $this->cartLines[$productId] = $quantity;
        }

        return $this->cart();
    }

    public function remove(string $productId): Cart
    {
        unset($this->cartLines[$productId]);

        return $this->cart();
    }

    public function checkoutUrl(): string
    {
        return '/checkout/';
    }

    public function recent(int $limit): array
    {
        if ($this->guest) {
            throw new SignInRequiredException('guest');
        }

        return [new Order('000001', 'fulfilled', new \DateTimeImmutable('2026-08-01'), 12500.0, 'ARS', [new OrderLine('TRAIN01', 'Wooden train', 1, 12500.0)])];
    }

    public function find(string $orderId): ?Order
    {
        foreach ($this->recent(5) as $order) {
            if ($order->orderId === $orderId) {
                return $order;
            }
        }

        return null;
    }

    public function options(?string $postalCode): array
    {
        return [new FulfillmentOption('store-pickup', 'pickup', 'Store pickup', 0.0, 'ARS')];
    }

    public function principalId(): string
    {
        return $this->guest ? 'guest-test' : 'customer-1';
    }

    public function isGuest(): bool
    {
        return $this->guest;
    }

    public function customer(): ?CustomerInterface
    {
        return null;
    }

    /** @var list<string> sessions whose cart was attributed */
    public array $attributed = [];

    public function attributeCart(string $sessionId): void
    {
        $this->attributed[] = $sessionId;
    }

    /** @var list<array{string, string, int}> session, variant code and units credited */
    public array $attributedItems = [];

    public function attributeItem(string $sessionId, string $variantCode, int $units): void
    {
        $this->attributedItems[] = [$sessionId, $variantCode, $units];
    }

    public function profile(): array
    {
        return ['signed_in' => !$this->guest];
    }
}
