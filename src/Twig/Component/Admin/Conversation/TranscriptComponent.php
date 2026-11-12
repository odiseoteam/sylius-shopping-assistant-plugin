<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Twig\Component\Admin\Conversation;

use Odiseo\SyliusShoppingAssistantPlugin\Conversation\Transcript;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\TwigHooks\Twig\Component\HookableComponentTrait;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;

/**
 * The transcript with the products, variants and order each card named resolved for display.
 *
 * @phpstan-import-type Line from Transcript
 * @phpstan-import-type Tool from Transcript
 *
 * @phpstan-type ResolvedLine array{code: string, note: ?string, quantity: ?int, product: ?ProductInterface, variant: ?ProductVariantInterface}
 * @phpstan-type ResolvedTool array{name: string, title: ?string, products: list<ResolvedLine>, steps: list<array{label: string, detail: ?string, products: list<ResolvedLine>}>, order: ?array{number: string, summary: ?string, next_step: ?string, entity: ?OrderInterface}}
 */
class TranscriptComponent
{
    use HookableComponentTrait;

    public ?AgentConversationInterface $conversation = null;

    /** @var array<string, ProductInterface> */
    private array $products = [];

    /** @var array<string, ProductVariantInterface> */
    private array $variants = [];

    /**
     * @param RepositoryInterface<ProductInterface>        $productRepository
     * @param RepositoryInterface<ProductVariantInterface> $variantRepository
     * @param RepositoryInterface<OrderInterface>          $orderRepository
     */
    public function __construct(
        private readonly Transcript $transcript,
        private readonly RepositoryInterface $productRepository,
        private readonly RepositoryInterface $variantRepository,
        private readonly RepositoryInterface $orderRepository,
    ) {
    }

    /** @return list<array{role: string, text: ?string, tools: list<ResolvedTool>, createdAt: \DateTimeImmutable}> */
    #[ExposeInTemplate(name: 'entries')]
    public function getEntries(): array
    {
        if (null === $this->conversation) {
            return [];
        }

        $entries = $this->transcript->entries($this->conversation);

        $codes = [];
        foreach ($entries as $entry) {
            foreach ($entry['tools'] as $tool) {
                foreach ([$tool['products'], ...array_column($tool['steps'], 'products')] as $lines) {
                    foreach ($lines as $line) {
                        $codes[$line['code']] = true;
                    }
                }
            }
        }

        $this->loadCatalog(array_keys($codes));

        $resolved = [];
        foreach ($entries as $entry) {
            $resolved[] = ['tools' => array_map($this->resolveTool(...), $entry['tools'])] + $entry;
        }

        return $resolved;
    }

    /**
     * Products and variants by code, in one query each; a product id is either. Disabled ones too:
     * the admin shows what the agent showed then.
     *
     * @param list<string> $codes
     */
    private function loadCatalog(array $codes): void
    {
        $this->products = [];
        $this->variants = [];
        if ([] === $codes) {
            return;
        }

        /** @var ProductInterface $product */
        foreach ($this->productRepository->findBy(['code' => $codes]) as $product) {
            $this->products[(string) $product->getCode()] = $product;
        }

        $variantCodes = array_values(array_diff($codes, array_keys($this->products)));
        /** @var ProductVariantInterface $variant */
        foreach ([] === $variantCodes ? [] : $this->variantRepository->findBy(['code' => $variantCodes]) as $variant) {
            $this->variants[(string) $variant->getCode()] = $variant;
        }
    }

    /**
     * @param Tool $tool
     *
     * @return ResolvedTool
     */
    private function resolveTool(array $tool): array
    {
        $steps = [];
        foreach ($tool['steps'] as $step) {
            $steps[] = ['label' => $step['label'], 'detail' => $step['detail'], 'products' => $this->resolveLines($step['products'])];
        }

        $order = $tool['order'];

        return [
            'name' => $tool['name'],
            'title' => $tool['title'],
            'products' => $this->resolveLines($tool['products']),
            'steps' => $steps,
            'order' => null === $order ? null : $order + ['entity' => $this->order($order['number'])],
        ];
    }

    /**
     * @param list<Line> $lines
     *
     * @return list<ResolvedLine>
     */
    private function resolveLines(array $lines): array
    {
        $resolved = [];
        foreach ($lines as $line) {
            $variant = $this->variants[$line['code']] ?? null;
            $product = $this->products[$line['code']] ?? $variant?->getProduct();
            $resolved[] = $line + [
                'product' => $product instanceof ProductInterface ? $product : null,
                'variant' => $variant,
            ];
        }

        return $resolved;
    }

    /** The conversation customer's order with that number; another customer's never links. */
    private function order(string $number): ?OrderInterface
    {
        $customer = $this->conversation?->getCustomer();
        if (null === $customer) {
            return null;
        }

        $order = $this->orderRepository->findOneBy(['number' => ltrim($number, '#'), 'customer' => $customer]);

        return $order instanceof OrderInterface ? $order : null;
    }
}
