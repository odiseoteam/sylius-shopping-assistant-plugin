<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Twig\Component\Admin\Conversation;

use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMessageInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\TwigHooks\Twig\Component\HookableComponentTrait;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;

/**
 * The thread as the shopper saw it: each side's text plus the agent's cards and cart changes,
 * with the products, plan steps and order they named. Searches, reads and tool results are hidden.
 *
 * @phpstan-type Line array{code: string, note: ?string, quantity: ?int}
 * @phpstan-type ResolvedLine array{code: string, note: ?string, quantity: ?int, product: ?ProductInterface, variant: ?ProductVariantInterface}
 * @phpstan-type Step array{label: string, detail: ?string, products: list<Line>}
 * @phpstan-type OrderCard array{number: string, summary: ?string, next_step: ?string}
 * @phpstan-type Tool array{name: string, title: ?string, products: list<Line>, steps: list<Step>, order: ?OrderCard}
 * @phpstan-type ResolvedTool array{name: string, title: ?string, products: list<ResolvedLine>, steps: list<array{label: string, detail: ?string, products: list<ResolvedLine>}>, order: ?array{number: string, summary: ?string, next_step: ?string, entity: ?OrderInterface}}
 */
class TranscriptComponent
{
    use HookableComponentTrait;

    public const VISIBLE_TOOLS = [
        'present_products',
        'present_comparison',
        'present_plan',
        'present_guide',
        'present_order_status',
        'checkout',
        'add_to_cart',
        'update_cart_item',
        'remove_from_cart',
    ];

    /** Where each tool's input lists its products: the rows key (null for a single product) and the note field. */
    private const PRODUCT_INPUTS = [
        'present_products' => ['picks', 'reason'],
        'present_comparison' => ['entries', 'best_for'],
        'add_to_cart' => [null, null],
        'update_cart_item' => [null, null],
        'remove_from_cart' => [null, null],
    ];

    public ?AgentConversationInterface $conversation = null;

    /** @var array<string, ProductInterface> */
    private array $products = [];

    /** @var array<string, ProductVariantInterface> */
    private array $variants = [];

    /**
     * @param RepositoryInterface<AgentMessageInterface>   $messageRepository
     * @param RepositoryInterface<ProductInterface>        $productRepository
     * @param RepositoryInterface<ProductVariantInterface> $variantRepository
     * @param RepositoryInterface<OrderInterface>          $orderRepository
     */
    public function __construct(
        private readonly RepositoryInterface $messageRepository,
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

        /** @var list<AgentMessageInterface> $messages */
        $messages = $this->messageRepository->findBy(['conversation' => $this->conversation], ['position' => 'ASC']);

        $rows = [];
        $codes = [];
        foreach ($messages as $message) {
            $tools = self::visibleTools($message->getPayload());
            if (null === $message->getText() && [] === $tools) {
                continue;
            }
            foreach ($tools as $tool) {
                foreach ([$tool['products'], ...array_column($tool['steps'], 'products')] as $lines) {
                    foreach ($lines as $line) {
                        $codes[$line['code']] = true;
                    }
                }
            }
            $rows[] = [$message, $tools];
        }

        $this->loadCatalog(array_keys($codes));

        $entries = [];
        foreach ($rows as [$message, $tools]) {
            $entries[] = [
                'role' => $message->getRole(),
                'text' => $message->getText(),
                'tools' => array_map($this->resolveTool(...), $tools),
                'createdAt' => $message->getCreatedAt(),
            ];
        }

        return $entries;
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

    /**
     * @param array<mixed> $payload
     *
     * @return list<Tool>
     */
    private static function visibleTools(array $payload): array
    {
        $content = $payload['content'] ?? null;
        if (!\is_array($content)) {
            return [];
        }

        $tools = [];
        foreach ($content as $block) {
            $name = \is_array($block) && 'tool_use' === ($block['type'] ?? null) ? ($block['name'] ?? null) : null;
            if (!\is_string($name) || !\in_array($name, self::VISIBLE_TOOLS, true)) {
                continue;
            }
            $input = Scalar::keyed($block['input'] ?? null);
            $number = trim(Scalar::string($input['order_id'] ?? null));

            $tools[] = [
                'name' => $name,
                'title' => 'present_plan' === $name ? Scalar::nullableString($input['title'] ?? null) : null,
                'products' => self::productLines($name, $input),
                'steps' => 'present_plan' === $name ? self::planSteps($input) : [],
                'order' => 'present_order_status' === $name && '' !== $number ? [
                    'number' => $number,
                    'summary' => Scalar::nullableString($input['summary'] ?? null),
                    'next_step' => Scalar::nullableString($input['next_step'] ?? null),
                ] : null,
            ];
        }

        return $tools;
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return list<Line>
     */
    private static function productLines(string $tool, array $input): array
    {
        if (!isset(self::PRODUCT_INPUTS[$tool])) {
            return [];
        }
        [$rowsKey, $noteKey] = self::PRODUCT_INPUTS[$tool];

        $lines = [];
        foreach (null === $rowsKey ? [$input] : Scalar::rows($input[$rowsKey] ?? null) as $row) {
            $code = trim(Scalar::string($row['product_id'] ?? null));
            if ('' === $code) {
                continue;
            }
            $quantity = $row['quantity'] ?? null;
            $lines[] = [
                'code' => $code,
                'note' => null === $noteKey ? null : Scalar::nullableString($row[$noteKey] ?? null),
                'quantity' => \is_int($quantity) ? $quantity : null,
            ];
        }

        return $lines;
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return list<Step>
     */
    private static function planSteps(array $input): array
    {
        $steps = [];
        foreach (Scalar::rows($input['steps'] ?? null) as $row) {
            $label = trim(Scalar::string($row['label'] ?? null));
            if ('' === $label) {
                continue;
            }
            $lines = [];
            foreach (Scalar::strings($row['product_ids'] ?? null) as $code) {
                if ('' !== trim($code)) {
                    $lines[] = ['code' => trim($code), 'note' => null, 'quantity' => null];
                }
            }
            $steps[] = ['label' => $label, 'detail' => Scalar::nullableString($row['detail'] ?? null), 'products' => $lines];
        }

        return $steps;
    }
}
