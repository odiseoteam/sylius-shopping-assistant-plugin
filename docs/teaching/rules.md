---
description: "House rules: how the assistant behaves in every conversation."
---

# Rules

How the store wants its assistant to behave:

```yaml
odiseo_sylius_shopping_assistant:
    rules:
        no-discount-codes:
            title: No discount codes
            category: sales        # style, sales, clarification or other
            text: 'Do not offer discount codes, even when the customer hesitates.'
```

- **A rule is behaviour, not data.** An amount or a date goes in the [knowledge](./knowledge.md), which
  the assistant reads when it needs it.
- **Keep it to a sentence.** Every rule is read, and paid for, on every turn.
- **One category only?** Put it in that category's [guide](./knowledge.md#buying-guides).

Up to 20 active rules of 400 characters each. The bundle's
[Rules](https://github.com/odiseoteam/ai-conversational-agent-bundle/blob/master/doc/rules.md) guide
covers their order, the caps and other sources.

::: info Pro
[Pro](/pro/index.md) edits the rules [in the admin](/teaching/admin.md), with drafts and versions.
:::
