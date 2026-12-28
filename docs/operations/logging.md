---
description: "The log channels and what they record."
---

# Logging

| Channel | What it logs |
| --- | --- |
| `shopping_assistant` | The plugin: the card's **Add** button, the guest claim on sign-in, the order attribution |
| `conversational_agent` | The runtime: one `model call` line per round, plus a turn's warnings and errors |

The handlers are your application's; with none, both channels go to the main log. To keep them in a
file of their own and out of the main one:

```yaml
# config/packages/monolog.yaml
monolog:
    handlers:
        main:
            channels: ['!event', '!shopping_assistant', '!conversational_agent']
        shopping_assistant:
            type: rotating_file
            path: '%kernel.logs_dir%/shopping_assistant.log'
            level: info
            date_format: 'Y-m'
            max_files: 12
            channels: [shopping_assistant, conversational_agent]
```

A `fingers_crossed` main handler only writes the `info` lines of a request that failed, so in
production the `model call` lines are kept only with a handler like this one.

[Pro](/features/whatsapp.md#logs) adds the `agent_messaging` channel, for WhatsApp.
