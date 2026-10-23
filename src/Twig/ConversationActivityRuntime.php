<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Twig;

use Doctrine\ORM\EntityManagerInterface;
use Odiseo\AiConversationalAgentBundle\Bridge\Doctrine\Model\SpendEntryInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMessageInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Settings\ModelChoices;
use Twig\Extension\RuntimeExtensionInterface;

/**
 * Grid values that aren't columns: the shopper's first message, how many they wrote and the
 * spend. The first row that asks loads them for every conversation on the page: three queries,
 * not three per row.
 */
final class ConversationActivityRuntime implements RuntimeExtensionInterface
{
    private const EXCERPT_LENGTH = 200;

    /** @var array<int, array{firstMessage: ?string, messages: int, spendUsd: float, models: list<string>}> */
    private array $activity = [];

    /**
     * @param class-string<AgentConversationInterface> $conversationClass
     * @param class-string<AgentMessageInterface>      $messageClass
     * @param class-string<SpendEntryInterface>        $spendEntryClass
     */
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly string $conversationClass,
        private readonly string $messageClass,
        private readonly string $spendEntryClass,
    ) {
    }

    /** @return array{firstMessage: ?string, messages: int, spendUsd: float, models: list<string>} each model as "Claude Haiku 5.5 (Anthropic)" */
    public function activity(AgentConversationInterface $conversation): array
    {
        $id = (int) $conversation->getId();
        if (!isset($this->activity[$id])) {
            $this->load($conversation);
        }

        return $this->activity[$id];
    }

    private function load(AgentConversationInterface $requested): void
    {
        $rootClass = $this->em->getClassMetadata($this->conversationClass)->rootEntityName;
        $sessions = [(int) $requested->getId() => $requested->getSessionId()];
        foreach ($this->em->getUnitOfWork()->getIdentityMap()[$rootClass] ?? [] as $conversation) {
            if ($conversation instanceof AgentConversationInterface && !isset($this->activity[(int) $conversation->getId()])) {
                $sessions[(int) $conversation->getId()] = $conversation->getSessionId();
            }
        }

        $written = fn (string $alias) => \sprintf("%1\$s.conversation IN (:ids) AND %1\$s.role = 'user' AND %1\$s.text IS NOT NULL", $alias);

        /** @var list<array{conversation: int|string, messages: int|string}> $counts */
        $counts = $this->em->createQueryBuilder()
            ->select('IDENTITY(m.conversation) AS conversation', 'COUNT(m.id) AS messages')
            ->from($this->messageClass, 'm')
            ->where($written('m'))
            ->groupBy('m.conversation')
            ->setParameter('ids', array_keys($sessions))
            ->getQuery()
            ->getArrayResult();
        $messages = array_column($counts, 'messages', 'conversation');

        /** @var list<array{conversation: int|string, text: string}> $firsts */
        $firsts = $this->em->createQueryBuilder()
            ->select('IDENTITY(m.conversation) AS conversation', \sprintf('SUBSTRING(m.text, 1, %d) AS text', self::EXCERPT_LENGTH))
            ->from($this->messageClass, 'm')
            ->where($written('m'))
            ->andWhere(\sprintf('m.position = (SELECT MIN(f.position) FROM %s f WHERE f.conversation = m.conversation AND %s)', $this->messageClass, $written('f')))
            ->setParameter('ids', array_keys($sessions))
            ->getQuery()
            ->getArrayResult();
        $firstMessages = array_column($firsts, 'text', 'conversation');

        /** @var list<array{session: string, usd: int|string|float}> $spend */
        $spend = $this->em->createQueryBuilder()
            ->select('s.sessionId AS session', 'SUM(s.usd) AS usd')
            ->from($this->spendEntryClass, 's')
            ->where('s.sessionId IN (:sessions)')
            ->groupBy('s.sessionId')
            ->setParameter('sessions', array_values($sessions))
            ->getQuery()
            ->getArrayResult();
        $spendBySession = array_column($spend, 'usd', 'session');

        // Grouped with an aggregate first, not DISTINCT: a host walker may append ORDER BY on the id.
        /** @var list<array{calls: int|string, session: string, model: string}> $used */
        $used = $this->em->createQueryBuilder()
            ->select('COUNT(s.id) AS calls', 's.sessionId AS session', 's.model AS model')
            ->from($this->spendEntryClass, 's')
            ->where('s.sessionId IN (:sessions)')
            ->andWhere('s.model IS NOT NULL')
            ->groupBy('s.sessionId')
            ->addGroupBy('s.model')
            ->setParameter('sessions', array_values($sessions))
            ->getQuery()
            ->getArrayResult();
        $models = [];
        foreach ($used as $row) {
            $models[$row['session']][] = ModelChoices::describe($row['model']);
        }

        foreach ($sessions as $id => $session) {
            $this->activity[$id] = [
                'firstMessage' => $firstMessages[$id] ?? null,
                'messages' => (int) ($messages[$id] ?? 0),
                'spendUsd' => (float) ($spendBySession[$session] ?? 0),
                'models' => $models[$session] ?? [],
            ];
        }
    }
}
