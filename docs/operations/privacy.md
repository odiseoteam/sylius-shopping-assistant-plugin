---
description: "What goes to the model provider, what is stored and for how long."
---

# Privacy

## What goes to the model provider

The conversation, the tool results the assistant reads (products, the cart, the customer's orders)
and the memory facts go to the provider of each [model role](/getting-started/model.md). Telling
customers which provider handles their conversation is the store's responsibility: add it to your
privacy policy, and link it under the composer with the
[widget's foot hook](/extending/widget.md#notes-under-the-composer).

## What the store keeps

| Data | Kept | Deleted by |
| --- | --- | --- |
| Conversations and messages | `conversations.retention_days` after the last activity (180 by default) | `agent:prune`, or deleting it in the admin |
| Memory facts | `memory.retention_days` after the last update (180 by default) | `agent:prune` |

Schedule [`agent:prune`](./console.md) daily.

Pro keeps the [handoff cases](/features/handoff.md#what-is-kept) and the
[WhatsApp messages](/features/whatsapp.md#privacy) too.

## Turning memory off

With `memory.enabled: false` nothing is remembered between visits.

## Analytics

The widget's [analytics events](/extending/widget.md#measuring-the-chat) never carry what the person
wrote.
