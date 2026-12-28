---
description: "Which options read environment variables, and how."
---

# Environment variables

The plugin reads no environment variable of its own: the configuration does. The
[installation](/getting-started/installation.md#_4-configure-the-plugin) wires these, so the model and
the budgets can change per environment in `.env.local` or the server:

| Variable | Option | Default |
| --- | --- | --- |
| `SHOPPING_ASSISTANT_TURN_PLATFORM` | `models.turn.platform` | `anthropic` |
| `SHOPPING_ASSISTANT_TURN_MODEL` | `models.turn.model` | `claude-haiku-5-5` |
| `SHOPPING_ASSISTANT_TURN_THINKING_EFFORT` | `models.turn.thinking_effort` | `low` |
| `SHOPPING_ASSISTANT_MEMORY_PLATFORM` | `models.memory.platform` | `anthropic` |
| `SHOPPING_ASSISTANT_MEMORY_MODEL` | `models.memory.model` | `claude-haiku-5-5` |
| `SHOPPING_ASSISTANT_SESSION_BUDGET_USD` | `budgets.session_usd` | `0.5` |
| `SHOPPING_ASSISTANT_DAILY_BUDGET_USD` | `budgets.daily_usd` | `20` |

The platform bridges read their own keys: `ANTHROPIC_API_KEY`, `OPENAI_API_KEY`.

Any other option can come from a variable the same way:

```yaml
odiseo_sylius_shopping_assistant:
    budgets:
        monthly_usd: '%env(float:SHOPPING_ASSISTANT_MONTHLY_BUDGET_USD)%'
    access:
        token: '%env(SHOPPING_ASSISTANT_ACCESS_TOKEN)%'
```

Except the ones read while the container is built: `memory.extraction_prompt_file` and the
`resources` classes.

::: info Pro
[Pro](/pro/index.md) sets a model, an API key and a cap per channel [in the admin](/teaching/admin.md#configuration),
over the environment.
:::
