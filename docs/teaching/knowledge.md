---
description: "Policies, buying guides and contact details in Markdown files."
---

# Knowledge

`search_knowledge` answers from your store's own knowledge: policies (returns, shipping, payment,
invoices), buying guides and short facts, from every source together.

A question about the store's terms makes the assistant read it first: see
[Grounding](/configuration/reference.md#grounding).

## Markdown files

One file per topic in `knowledge_dir` (default `config/shopping_assistant/knowledge`):

```markdown
---
id: returns
title: Returns and exchanges
kind: policy          # policy, guide or snippet
when: Returns, refunds and exchanges for another size.
url: /returns
---
# Returns and exchanges

## Can I return an item?

Yes, within 30 days from delivery, unused and in its original packaging.

## When do I get my money back?

Within 10 business days, on the original payment method.
```

- **One `##` section per question.** A section is what a search returns: word the heading as a
  customer would ask it, and the answer as facts. Deeper headings stay inside their section.
- **The front matter is optional.** Without it, the file name is the id and the first heading the
  title. `enabled: false` leaves a file out. Ids must be unique across sources.
- **Data, not instructions.** What the assistant reads is information. How it should behave goes in
  [rules](./rules.md).
- **Edits show at once.** Files are read on every search.

`knowledge_dir: null` leaves the files out.

## Buying guides

The assistant knows every `kind: guide` document by its title and `when`, and reads it before it
recommends. Write `when` as the requests it answers.
Policies and snippets aren't listed: they're found by searching.

A guide says what to ask and what to recommend in its category: its criteria, each with all its
options, what goes with what, how much is needed.

```markdown
---
id: christmas-trees
title: How to choose a Christmas tree
kind: guide
when: Choosing an artificial Christmas tree by height, fullness and lights.
---
# How to choose a Christmas tree

- Height: up to 1.30 m · 1.50 to 1.80 m · over 2 m
- Fullness: slim · standard · full
- Lights: none · warm white · multicolour

## How to choose a Christmas tree

...
```

- **Open with a short summary** of how to choose, each criterion with its options, before the first
  `##`: it's what a broad question ("christmas trees") finds.
- **List every option** of each criterion, as a customer would answer it.
- **Make criteria attributes** where you can: the assistant can then filter products by them.

Up to 20 guides. With guides, the [selling style](./selling-style.md) says how to guide a purchase.

## How to reach you

Some things only a person can solve: changing an order, a refund, a complaint. Write a document with
your contact and when you answer, and the assistant gives it when the customer needs it:

```markdown
---
id: contact
title: How to reach us
kind: policy
when: Talking to a person, a complaint, or a change to an order.
url: /contact-us
---
# How to reach us

## How do I talk to a person?

On WhatsApp, https://wa.me/5491100000000, or at help@example.com.

## When do you answer?

Monday to Friday, from 9 to 18, within the day.
```

A link in an answer is clickable when it goes to your shop, to one of your
[contact links](/operations/spend.md#the-contact-card) or to a [host you allow](/configuration/reference.md#widget).

::: info Pro
[Pro](/pro/index.md) [hands the case to your team](/features/handoff.md): a reference, a summary and a queue in the admin.
:::

## Your own source

Products' FAQs, a helpdesk, an external CMS: any source can add documents, and a search engine of
your own can rank them. See [Knowledge sources](/extending/knowledge-sources.md).

::: info Pro
[Pro](/pro/index.md) reads [Sylius CMS pages](/features/search-and-cms.md#sylius-cms), and edits the knowledge
[in the admin](/teaching/admin.md), with drafts and versions.
:::
