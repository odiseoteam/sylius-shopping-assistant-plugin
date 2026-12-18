<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Conversation;

use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMessageInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;

/**
 * The thread as the shopper saw it: each side's text plus the agent's cards and cart changes,
 * with the products, plan steps and order they named. Searches, reads and tool results are hidden.
 * Products are named by code: whoever shows them resolves them.
 *
 * @phpstan-type Line array{code: string, note: ?string, quantity: ?int}
 * @phpstan-type Step array{label: string, detail: ?string, products: list<Line>}
 * @phpstan-type OrderCard array{number: string, summary: ?string, next_step: ?string}
 * @phpstan-type Tool array{name: string, title: ?string, products: list<Line>, steps: list<Step>, order: ?OrderCard}
 * @phpstan-type Entry array{role: string, text: ?string, tools: list<Tool>, createdAt: \DateTimeImmutable}
 */
final class Transcript
{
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

    /**
     * @param RepositoryInterface<AgentMessageInterface> $messageRepository
     * @param list<string>                               $moreTools         tools of other packages it shows, besides VISIBLE_TOOLS
     */
    public function __construct(
        private readonly RepositoryInterface $messageRepository,
        private readonly array $moreTools = [],
    ) {
    }

    /** @return list<Entry> */
    public function entries(AgentConversationInterface $conversation): array
    {
        /** @var list<AgentMessageInterface> $messages */
        $messages = $this->messageRepository->findBy(['conversation' => $conversation], ['position' => 'ASC']);

        $entries = [];
        foreach ($messages as $message) {
            $tools = $this->visibleTools($message->getPayload());
            if (null === $message->getText() && [] === $tools) {
                continue;
            }
            $entries[] = [
                'role' => $message->getRole(),
                'text' => $message->getText(),
                'tools' => $tools,
                'createdAt' => $message->getCreatedAt(),
            ];
        }

        return $entries;
    }

    /**
     * @param array<mixed> $payload
     *
     * @return list<Tool>
     */
    private function visibleTools(array $payload): array
    {
        $content = $payload['content'] ?? null;
        if (!\is_array($content)) {
            return [];
        }

        $tools = [];
        foreach ($content as $block) {
            $name = \is_array($block) && 'tool_use' === ($block['type'] ?? null) ? ($block['name'] ?? null) : null;
            if (!\is_string($name) || !\in_array($name, [...self::VISIBLE_TOOLS, ...$this->moreTools], true)) {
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
