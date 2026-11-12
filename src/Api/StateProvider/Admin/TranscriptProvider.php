<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Api\StateProvider\Admin;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Api\Model\TranscriptEntry;
use Odiseo\SyliusShoppingAssistantPlugin\Conversation\Transcript;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A conversation's messages as its transcript: what each side said and the cards the agent
 * showed, without the tool calls and results in between.
 *
 * @implements ProviderInterface<TranscriptEntry>
 */
final class TranscriptProvider implements ProviderInterface
{
    /** @param RepositoryInterface<AgentConversationInterface> $conversationRepository */
    public function __construct(
        private readonly RepositoryInterface $conversationRepository,
        private readonly Transcript $transcript,
    ) {
    }

    /** @return list<TranscriptEntry> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $conversation = $this->conversationRepository->find($uriVariables['conversationId'] ?? null);
        if (!$conversation instanceof AgentConversationInterface) {
            throw new NotFoundHttpException('Conversation not found.');
        }

        return array_map(
            static fn (array $entry): TranscriptEntry => new TranscriptEntry($entry['role'], $entry['text'], $entry['tools'], $entry['createdAt']),
            $this->transcript->entries($conversation),
        );
    }
}
