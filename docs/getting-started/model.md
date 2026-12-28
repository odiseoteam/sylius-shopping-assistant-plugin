---
description: "Connect Claude or OpenAI, and choose the model of each role."
---

# Connecting the model

The assistant has three model roles, and each one names its platform:

| Role | What it does | Default |
| --- | --- | --- |
| Turn | Talks to the customer and calls the tools | Claude Haiku 5.5, `low` effort |
| Memory | Extracts what the customer said they like, after the turn | Claude Haiku 5.5 |
| Judge | Grades [evals](/teaching/evals.md); never runs in the shop | Claude Sonnet 5.5 |

Install the Symfony AI bridge of every platform a role uses.

## Claude

```bash
composer require symfony/ai-anthropic-platform
```

```yaml
# config/packages/ai.yaml
ai:
    platform:
        anthropic:
            api_key: '%env(ANTHROPIC_API_KEY)%'
            cache_retention: none
```

With Flex, the recipe of `symfony/ai-bundle` creates this file: add `cache_retention: none` to it.

Set `ANTHROPIC_API_KEY` in `.env.local` or the server environment.

## OpenAI

```bash
composer require symfony/ai-open-ai-platform
```

```yaml
# config/packages/ai.yaml
ai:
    platform:
        openai:
            api_key: '%env(OPENAI_API_KEY)%'
```

Its caching is automatic. Then point a role at it:

```dotenv
SHOPPING_ASSISTANT_TURN_PLATFORM=openai
SHOPPING_ASSISTANT_TURN_MODEL=gpt-5.4-mini
```

The memory stays on Anthropic unless `SHOPPING_ASSISTANT_MEMORY_PLATFORM` says otherwise, and the judge
unless `models.judge` does: with a mix, both keys are needed.

::: tip Only an OpenAI key
Run the memory on `gpt-5.4`, not `gpt-5.4-mini`.
:::

## Other models

Every configured model needs a price, so spend can be capped. A model the bundle doesn't know goes
under `prices`, and what it can do under `capabilities`; the bundle's
[Models and providers](https://github.com/odiseoteam/ai-conversational-agent-bundle/blob/master/doc/models.md)
guide lists the keys. A model without thinking ignores the effort.

## Per channel

The configuration applies to every channel. With [Pro](/teaching/admin.md#configuration), each channel picks
its own models, effort and API keys in the admin.

Before you go live, read [Privacy](/operations/privacy.md).

Next: [Your first conversation](./first-conversation.md).
