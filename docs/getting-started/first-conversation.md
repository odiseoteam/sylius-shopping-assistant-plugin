---
description: "Try the assistant in the terminal and in the shop, and the checklist before going live."
---

# Your first conversation

## In the terminal

```bash
bin/console agent:chat
```

It chats with the assistant from the console, with a real cart: a quick way to check the model is
connected before touching the shop.

## In the shop

Open the shop: a launcher shows in the corner. Ask for a product, add it to the cart, ask about
shipping. The conversation shows up in the admin under **Shopping Assistant > Conversations**, with
its transcript and what it cost.

Nothing shows? See [Troubleshooting](/operations/troubleshooting.md#the-widget-doesn-t-show).

## Every card, without a model call

In `dev`, `/agent/showcase` renders the assistant's cards (products, comparison, plan, guide,
checkout, order status) over your real products, with no model call. Point `showcase.fixture` to a
JSON file:

```yaml
odiseo_sylius_shopping_assistant:
    showcase:
        fixture: '%kernel.project_dir%/config/shopping_assistant/showcase.json'
```

```json
{
    "products": ["Apollo_T_Shirt", "Aurora_Surge_T_Shirt"],
    "orders": [],
    "cards": [
        {
            "label": "Products",
            "tool": "present_products",
            "input": {
                "title": "Tees that hold their shape",
                "layout": "carousel",
                "picks": [
                    { "product_id": "Apollo_T_Shirt", "reason": "Heavier cotton" },
                    { "product_id": "Aurora_Surge_T_Shirt" }
                ]
            }
        }
    ],
    "suggestions": ["Compare the two", "Do you ship to my area?"]
}
```

- `products` are product codes of your catalog: only those can appear on a card.
- Each card is a presentation tool and the input the model would give it.
- `orders` lists orders an order status card may show.

Use it to check your theme on every card. Without a fixture the page answers 404.

## Before going live

- [ ] Write the store's [knowledge](/teaching/knowledge.md): returns, shipping, payment, and a guide
      for the categories where customers need help to choose.
- [ ] Fill the [grounding lexicon](/configuration/reference.md#grounding) in your customers' language.
- [ ] Set the [spend caps](/operations/spend.md) and the contact links shown when one is reached.
- [ ] Write [how to reach you](/teaching/knowledge.md#how-to-reach-you), for what only a person can solve.
- [ ] Tell customers which provider handles their conversation ([Privacy](/operations/privacy.md)).
- [ ] Schedule `agent:prune` daily ([Console commands](/operations/console.md)).
- [ ] Open it to a few people first, with a [restricted launch](/operations/restricted-launch.md).
