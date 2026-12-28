---
description: "Pro: configuration per channel, rules and knowledge edited in the admin, with drafts and versions."
title: Editing in the admin
---

# Editing in the admin <span class="pro-badge">Pro</span>

Part of [Shopping Assistant Pro](/pro/index.md), the paid add-on of the free plugin.

Three screens under **Shopping Assistant** configure and teach the assistant without a deploy. What
they save goes in the database and lays over the configuration: an empty field, or an item nobody
edited, keeps what the configuration says.

| Screen | Per | What it changes | Versions |
| --- | --- | --- | --- |
| Configuration | Channel | The assistant on or off, models, API keys, spend caps, memory, presentation, voice, selling style | No: it keeps who saved it and when |
| Rules | All channels | The [house rules](/teaching/rules.md) | Yes |
| Knowledge | All channels | The [knowledge documents](/teaching/knowledge.md): policies, guides, short facts | Yes |

## Configuration

One configuration per channel, like other Sylius plugins' channel settings, in four tabs.

![A channel's configuration](/images/pro-configuration.png){.screenshot}

### General

- **Assistant on**: off, the channel shows no widget and the agent's routes answer 404.
- **Models**: the conversation model and its effort (low, medium or high), and the memory model,
  from a fixed list (Claude Haiku 5.5, Claude Sonnet 5, Claude Sonnet 5.5 and OpenAI Luna; only the
  ones whose platform is installed). A new configuration starts from the configured ones.
- **API keys**: one per platform, so the conversation and the memory can use different accounts.
  They're encrypted with Sylius' payment encrypter (`SYLIUS_PAYMENT_ENCRYPTION_KEY_PATH`). Left blank
  they keep the stored key; empty, the environment's key applies.
- **Spend caps**: per conversation, and per day for this channel. The configured daily cap still
  applies to the total.
- **Memory**: whether the assistant remembers what the customer says between visits, and how many
  days a memory is used after its last update. A memory belongs to the customer, not to a channel, so
  [`agent:prune`](/operations/console.md) keeps it for the longest retention any channel uses.

### Presentation

The brand and assistant names (the assistant uses them, and the assistant name labels the widget for
screen readers) and, per language, the welcome title and text and up to five starter chips. An empty
field keeps the plugin's translations.

### Tone of voice

How the assistant sounds and addresses the customer: formal or friendly, short or thorough answers,
emoji or none. Empty keeps the configured value its placeholder shows.

### Selling style

Off, Educational or Custom, starting at the configured [style](/teaching/selling-style.md). A preset saves only
its name, so its text keeps coming from the configuration and shows read-only. Choosing Custom
starts from the text on screen, which can then be edited, up to 1,200 characters.

## Versions

Rules and knowledge keep versions.

- **What the configuration brings is version 1.** A rule in `rules` or a file in `knowledge_dir` is
  listed and can be edited: the edit is saved as version 2 and replaces it. A later change to the
  file doesn't show while a saved version is in use.
- **The list** shows what the assistant does with each item (In use, Turned off, Draft, Unpublished
  changes), whether it's active and the version in use.
- **Save draft** keeps the change without using it. **Publish** adds a version, with an optional note
  on what changed and why. Publishing checks the caps (20 active rules of 400 characters, 20 guides)
  and explains what stops it.
- **History** lists every version with its date, author and note. **Compare** shows a version against
  the one in use. **Restore** copies a version to the draft, to publish it again.
- **Restore the original version** goes back to the configured item, so later changes to the file
  show up again.
- **Turning an item off** is a version too, and works on configured items.
- A publication reaches every process (the shop, a worker) within two seconds.

A knowledge document has no page field: a link goes in its text. The `url` a file sets in its front
matter is kept when the document is edited here.

![Editing a knowledge document](/images/pro-knowledge.png){.screenshot}

### A file change doesn't show

A document edited in the admin replaces its file. Use **Restore the original version** to go back to
the file.

## Other knowledge sources

The Knowledge screen lists the documents it edits; every other source, such as the
[CMS pages](/features/search-and-cms.md#sylius-cms) or [your own](/extending/knowledge-sources.md), shows in a box
under the list, with how many documents it gives. Implement `AdminDescribedSourceInterface` to give
yours a name (a translation key or text) and a link to where its documents are edited. Without it, the
box shows the class name and no link.

```php
use Odiseo\SyliusShoppingAgentPlugin\Knowledge\AdminDescribedSourceInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class FaqKnowledge implements KnowledgeSourceInterface, AdminDescribedSourceInterface
{
    public function __construct(private UrlGeneratorInterface $router)
    {
    }

    // documents(), as in any knowledge source

    public function adminLabel(): string
    {
        return 'app.knowledge.faqs';
    }

    public function adminUrl(): ?string
    {
        return $this->router->generate('app_admin_faq_index');
    }
}
```

The count reads every document of the source when the screen opens; a source that fails shows a dash.

## Permissions

The conversations, handoffs and configuration screens are resource routes (`permission: true`).
Rules and knowledge are routes of their own, `odiseo_shopping_agent_admin_{rule,document}_*`: with an
RBAC plugin, declare their permissions, for example `odiseo_shopping_agent.rule.view` for the list,
the history and the comparison, and `odiseo_shopping_agent.rule.update` for the rest.
