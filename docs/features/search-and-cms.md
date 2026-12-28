---
description: "Pro: catalog search on Elasticsearch and knowledge from Sylius CMS pages."
title: Elasticsearch and CMS
---

# Elasticsearch and CMS <span class="pro-badge">Pro</span>

Part of [Shopping Assistant Pro](/pro/index.md), the paid add-on of the free plugin.

Pro reads two more Sylius plugins when they're installed: the catalog from the BitBag Elasticsearch
index, and the knowledge from the Sylius CMS pages.

## Elasticsearch

With `bitbag/elasticsearch-plugin` installed, `search_products` runs on its index instead of Doctrine,
with nothing to turn on. To say how it searches:

```yaml
odiseo_sylius_shopping_assistant:
    catalog:
        elasticsearch:
            # Fields every term must match, with optional ^boost.
            # {locale} is the lowercase locale (es_ar), {locale_code} the locale as is (es_AR).
            fields: ['name_{locale}^3', 'short_description_{locale}', 'description_{locale}', 'attribute_brand_{locale_code}^2']
            name_field: 'name_{locale}'   # a name that starts with, or holds, the phrase ranks higher
            fuzziness: AUTO               # passed to Elasticsearch as is; "0" turns it off
            sorts:
                newest: { field: created_at, order: desc, description: 'newest first' }
            ranges:
                height_cm: { description: 'height in centimetres' }   # field: defaults to the name
```

- **`sorts`** adds result orders. The model is offered each one with its description.
- **`ranges`** adds numeric filters on fields you index as numbers. Say what it measures and in which
  unit. A measure the customer gives goes in the range, not in the query, so "1.50 m" finds every
  tree between 145 and 155 cm, however its name writes it. With no range declared, the tool doesn't
  offer the filter.

An alias of your own for [`CatalogReaderInterface`](/extending/replacing-parts.md) wins over it.

::: tip Evals
An [`eval_products`](/teaching/evals.md#what-a-case-starts-with) listing isn't in the index: list its code
in `seen_products` too.
:::

## Sylius CMS

With `sylius/cms-plugin` installed, the channel's enabled CMS pages are added to the
[knowledge](/teaching/knowledge.md), with ids `page:<code>`. Pages with `##` headings, one per question,
answer best.

Every enabled page counts: a page that is wrong or old misleads your customers too, so fix it in the
CMS. To leave the CMS out:

```yaml
odiseo_sylius_shopping_assistant:
    knowledge_cms: false
```
