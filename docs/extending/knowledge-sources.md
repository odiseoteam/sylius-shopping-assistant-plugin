---
description: "Answer from your own source of content or search."
---

# Knowledge sources

Besides the [Markdown files](/teaching/knowledge.md), any source can add documents: product
FAQs, a helpdesk, an external CMS. They're searched with the rest.

## Adding a source

Implement the runtime's `KnowledgeSourceInterface`. With autoconfiguration, the service is added on
its own:

```php
namespace App\Knowledge;

use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeDocument;
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeKind;
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeSourceInterface;

final class FreeShippingKnowledge implements KnowledgeSourceInterface
{
    public function documents(): iterable
    {
        yield new KnowledgeDocument(
            id: 'free-shipping',
            title: 'Free shipping',
            body: "## Is shipping free?\n\nYes, on orders over $100.",
            kind: KnowledgeKind::Snippet,
        );
    }
}
```

- Write the body as a Markdown file's: one `##` section per question.
- `KnowledgeKind::Guide` makes the document a [buying guide](/teaching/knowledge.md#buying-guides).
- Ids must be unique across sources.
- A source that fails is left out and logged, so a conversation never fails over it.

## Your own search

A store with a lot of content, or a search engine of its own (Elasticsearch, a vector store),
implements `KnowledgeSearchInterface` instead, autoconfigured like a source. It returns its own hits,
best first, and they're merged with the built-in search:

```php
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeHit;
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeSearchInterface;

final class VectorKnowledgeSearch implements KnowledgeSearchInterface
{
    /** @return list<KnowledgeHit> best first */
    public function search(string $query, int $limit): array
    {
        // Query your index and return its hits.
    }
}
```

To use only yours, remove the `odiseo_ai_conversational_agent.knowledge.lexical_search` service. The
bundle's [Knowledge](https://github.com/odiseoteam/ai-conversational-agent-bundle/blob/master/doc/knowledge.md)
guide covers the details.
