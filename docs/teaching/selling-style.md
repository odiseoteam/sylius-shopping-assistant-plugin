---
description: "How the assistant guides a purchase: ask first or show products at once."
---

# Selling style

How the assistant sells. The default, `educational`, does three things:

1. When someone asks for a category that has a [guide](./knowledge.md#buying-guides) without saying
   what they need, it lists up to three of the guide's criteria with their options, and asks one per
   turn before showing products.
2. When it suggests what goes with something, it shows those products.
3. When it says how much of something is needed, it takes the amount from a guide or the product's
   details, never from memory, and shows the product.

```yaml
odiseo_sylius_shopping_assistant:
    selling_style:
        preset: educational   # off, educational (the default) or custom
        presets:
            educational: ~    # your own text for this preset, for example to translate it
            custom: ~         # the paragraph of preset custom
```

It works with or without guides: a store without guides gets the rest.

## Adjusting it

- **One detail** ("ask the budget first", "never more than one question"): add a [rule](./rules.md).
- **The whole paragraph**: write it under `presets`, starting from the plugin's text
  (`ShoppingAssistantConfig::SELLING_STYLES`). A text may be a list, one `- ` line per instruction, up to
  1,200 characters.
- **Your own style**: `preset: custom` with `presets.custom`.

The container fails to build on `preset: custom` without its text, an unknown preset, or a text over
1,200 characters.

::: warning
A preset you rewrite no longer gets the plugin's improvements to it.
:::

::: info Pro
[Pro](/pro/index.md) sets a selling style [per channel, in the admin](/teaching/admin.md#configuration).
:::
