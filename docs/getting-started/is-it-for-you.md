---
description: "What the AI shopping assistant for Sylius 2 is good for, what it costs to run, and whether the free plugin or Pro fits."
---

# Is it for your store?

Sylius Shopping Assistant is an AI chatbot for **Sylius 2** stores: customers ask in their own words, and
it finds products, compares them, fills the cart, quotes shipping, answers policy questions and tracks
orders. It runs inside your Sylius application, with your own Claude or OpenAI key.

## What it's good for

| You want | It does |
| --- | --- |
| Customers to find the right product by describing what they need | Searches your catalog, compares and recommends, following your [buying guides](/teaching/knowledge.md#buying-guides) |
| The chat to sell, not only to answer | Works on the [real Sylius cart](/features/assistant.md#cart), up to the checkout |
| Fewer repeated questions about returns, shipping and orders | Answers from [your policies](/teaching/knowledge.md) and the signed-in customer's [orders](/features/assistant.md#orders) |
| It not to make things up | Only shows and adds products [a tool returned](/features/assistant.md#grounded-in-your-data) |
| The bill under control | [Caps](/operations/spend.md) per conversation, visitor, day and month |
| To know what it sold | [Statistics](/features/conversations.md) of carts, orders and assisted revenue |

## Free or Pro

The **free** plugin (MIT) is the whole assistant in the shop. A developer sets it up in files, and the
admin shows the conversations and the statistics.

**[Pro](/pro/index.md)** is a paid add-on over the free plugin. Choose it when:

- your team has to [take over a case](/features/handoff.md), with its reference and summary;
- you want to [sell on WhatsApp](/features/whatsapp.md) with the same assistant;
- whoever runs the store has to [change the rules, the knowledge and the settings](/teaching/admin.md) without
  a developer;
- you have several channels that need their own model, caps, voice or API key;
- your catalog is on [Elasticsearch](/features/search-and-cms.md), or your content on Sylius CMS.

You can start with the free one and add Pro later: what you set up stays.

## What it costs to run

The free plugin costs nothing. You pay the model's provider for what the conversations use, with your own
account; the [caps](/operations/spend.md) keep it in check, and the admin shows what each
conversation cost.

Next: [Requirements](./requirements.md).
