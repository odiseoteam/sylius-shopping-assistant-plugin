<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Twig\Component\Admin\Conversation;

use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMessageInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\TwigHooks\Twig\Component\HookableComponentTrait;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;

/**
 * El hilo como lo vio la persona: el texto de cada lado y, del agente, las cards que mostró y lo
 * que tocó del carrito. Búsquedas, lecturas y resultados de tools no se muestran.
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

    public ?AgentConversationInterface $conversation = null;

    /** @param RepositoryInterface<AgentMessageInterface> $messageRepository */
    public function __construct(
        private readonly RepositoryInterface $messageRepository,
    ) {
    }

    /** @return list<array{role: string, text: ?string, tools: list<string>, createdAt: \DateTimeImmutable}> */
    #[ExposeInTemplate(name: 'entries')]
    public function getEntries(): array
    {
        if (null === $this->conversation) {
            return [];
        }

        /** @var list<AgentMessageInterface> $messages */
        $messages = $this->messageRepository->findBy(['conversation' => $this->conversation], ['position' => 'ASC']);

        $entries = [];
        foreach ($messages as $message) {
            $tools = self::visibleTools($message->getPayload());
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
     * @return list<string>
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
            if (\is_string($name) && \in_array($name, self::VISIBLE_TOOLS, true)) {
                $tools[] = $name;
            }
        }

        return $tools;
    }
}
