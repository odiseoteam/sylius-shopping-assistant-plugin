---
description: "PHP, Sylius, Symfony and database versions, the model provider, and what Pro needs besides."
---

# Requirements

| | Versions |
| --- | --- |
| PHP | 8.2 · 8.3 · 8.4 |
| Sylius | 2.2 · 2.3 |
| Symfony | 7.4 (Symfony AI needs 7.3 or later) |
| Database | MySQL · PostgreSQL |

## A model provider

The assistant runs on **Claude** (Anthropic), **OpenAI** or both, with an API key for each one you
use. See [Connecting the model](./model.md).

## In your application

- **Sylius' own shop**, with Twig: the widget doesn't cover a headless storefront.
- **Webpack Encore** and a Node toolchain, to build the shop widget.
- **Shared PHP sessions** across every container that serves `/agent/*`: the cart lives in the
  session.

## Optional

| Package | What it adds |
| --- | --- |
| `sylius/api-bundle` with API Platform | The [admin API](/features/admin-api.md) |

## Pro <span class="pro-badge">Pro</span> {#pro}

[Shopping Assistant Pro](/pro/index.md) also needs:

- **Credentials** for Odiseo's private Composer repository, which come with the license.
- **Sylius' payment encryption key** (`SYLIUS_PAYMENT_ENCRYPTION_KEY_PATH`), used to store the API
  keys a channel saves in the admin. Sylius already uses it for the payment gateways: **if the store
  has a key, keep it**, since what was encrypted with it can't be read with another one. A new store
  points to a test key that comes in the repository: before production, point the variable to a file
  outside git and create the key with `bin/console sylius:payment:generate-key`.
- A **Messenger worker** in production, for the handoff notices and WhatsApp. Without one, the
  notices are sent during the conversation turn, and WhatsApp doesn't answer.
- A `framework.router.default_uri` pointing to the shop, so the links built in workers are right.

Optional: `sylius/cms-plugin` and `bitbag/elasticsearch-plugin`
([Elasticsearch and CMS](/features/search-and-cms.md)).

Next: [Installation](./installation.md), or [Installing Pro](./installation-pro.md).
