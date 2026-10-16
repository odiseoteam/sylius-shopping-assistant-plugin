<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Double;

use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeDocument;
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeHit;
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeSearchInterface;

final class InMemoryKnowledge implements KnowledgeSearchInterface
{
    public function search(string $query, int $limit): array
    {
        if (str_contains(mb_strtolower($query), 'return')) {
            $content = 'You have 30 days to return an unused product.';

            return [new KnowledgeHit(new KnowledgeDocument('page:returns', 'Returns', $content, url: '/pages/returns'), $content)];
        }

        return [];
    }
}
