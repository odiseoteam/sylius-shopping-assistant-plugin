---
description: "agent:chat, agent:prune and agent:eval."
---

# Console commands

| Command | What it does |
| --- | --- |
| `agent:chat` | Chats with the assistant from the terminal, with a real cart |
| `agent:prune` | Deletes old conversations and memory |
| `agent:eval` | Runs the [eval cases](/teaching/evals.md) |

## `agent:prune`

Deletes conversations inactive for more than `conversations.retention_days` (180 by default) and
memory not updated in `memory.retention_days`. Run it daily:

```bash
bin/console agent:prune             # deletes
bin/console agent:prune --dry-run   # only counts
```

## `agent:chat`

Uses `console_host` to build shop URLs when the request context has none:

```yaml
odiseo_sylius_shopping_assistant:
    console_host: shop.example.com
```

## The showcase

Not a command, but a dev tool: `/agent/showcase` renders every card without a model call. See
[Your first conversation](/getting-started/first-conversation.md#every-card-without-a-model-call).
