---
description: "Which file or setting to change for each kind of wrong answer."
---

# Where to improve what

When the assistant gets something wrong, the fix goes in one of a few places. Pick the place by
**what** is wrong, not by the conversation it showed up in.

| What is wrong | Where it goes | Example |
| --- | --- | --- |
| It behaves wrong in every category: a word, the tone, a sales habit | A [rule](./rules.md) | "Do not offer discount codes" |
| It doesn't know a fact about the store, or gets one wrong | [Knowledge](./knowledge.md): a Markdown file | "Returns are accepted within 30 days of delivery" |
| It doesn't know how to choose within one category | A [buying guide](./knowledge.md#buying-guides) | "Sizes: S, M, L or XL. For a gift, ask the age" |
| It guides a purchase in a way the store doesn't want | The [selling style](./selling-style.md) | Ask before showing products, or show them at once |
| It finds the wrong products, or misreads one | The catalog data and `search_notes` | The material filled in as an attribute; "Prices are in USD" |
| A whole flow works the wrong way | The skills, rarely | |

All of it lives in your project, as configuration and Markdown files.

::: info Pro
[Pro](/pro/index.md) changes the rules, the knowledge, the voice and the selling style [in the admin](/teaching/admin.md),
without a deploy.
:::

## Rules

A rule applies to every conversation and is paid for on every message: keep it to a sentence. It
says how to behave, never a fact: an amount, a date or a list of products goes in the knowledge,
which the assistant reads when it needs it. A rule that only applies to one category goes
in that category's guide.

## Knowledge

What the store knows: its policies, its buying guides and short facts, one section per question.
The assistant reads it when a request needs it. Changing a fact is changing a document.

## Selling style

How the assistant sells: whether it asks first in a category with a guide or shows products at once,
and whether it offers what goes with the product. Pick a preset or write your own; a single detail
("ask the budget first") is a rule.

## Catalog data

What a search returns is what the assistant knows about a product. **If customers choose by it,
make it an attribute**: the assistant can then filter by it and read it on the product.

`search_notes` is one line on how to search this catalog: which attributes exist, the currency, what
to leave out of a query.

```yaml
odiseo_sylius_shopping_assistant:
    search_notes: 'Prices are in USD. Put product attributes in filters.attributes, named as on the product page.'
```

## Skills

The procedures for each flow (search and discovery, purchase research, planning, customer care,
memory) ship with the plugin and load when a request needs them. A store rarely changes
them: a detail is a rule or the selling style.

To change a flow, copy that skill's folder from the plugin's `skills/` into a folder of your project,
and add the folder. A skill named like one of the plugin's replaces it; the rest stay the plugin's:

```yaml
odiseo_ai_conversational_agent:
    skills_dirs:
        - '%kernel.project_dir%/config/shopping_assistant/skills'
```

::: warning
Your copy no longer gets the plugin's improvements to the skills. Compare it with the new version on
every [upgrade](/project/upgrading.md).
:::

## After a change

Try the conversation that went wrong in the chat. To keep it from coming back, add it as an
[eval case](./evals.md).
