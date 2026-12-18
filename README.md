<h1 align="center">Sylius Shopping Assistant Plugin</h1>

<p align="center">
    <a href="https://packagist.org/packages/odiseoteam/sylius-shopping-assistant-plugin"><img src="https://img.shields.io/packagist/v/odiseoteam/sylius-shopping-assistant-plugin.svg?style=flat-square" alt="Version" /></a>
    <a href="https://packagist.org/packages/odiseoteam/sylius-shopping-assistant-plugin"><img src="https://img.shields.io/packagist/dt/odiseoteam/sylius-shopping-assistant-plugin.svg?style=flat-square" alt="Downloads" /></a>
    <a href="https://github.com/odiseoteam/sylius-shopping-assistant-plugin/actions/workflows/build.yaml"><img src="https://img.shields.io/github/actions/workflow/status/odiseoteam/sylius-shopping-assistant-plugin/build.yaml?branch=master&style=flat-square" alt="Build status" /></a>
    <img src="https://img.shields.io/badge/sylius-2.2%20%7C%202.3-1abb9c?style=flat-square" alt="Sylius versions" />
    <img src="https://img.shields.io/packagist/dependency-v/odiseoteam/sylius-shopping-assistant-plugin/php?style=flat-square" alt="PHP version" />
</p>

---

A shopping assistant for [Sylius](https://sylius.com) 2. From a chat widget in the shop, it
searches the catalog, compares products, fills the cart, quotes shipping, answers policy
questions and tracks orders. Every answer comes from the store's own data.

It is built on [`odiseoteam/ai-conversational-agent-bundle`](https://github.com/odiseoteam/ai-conversational-agent-bundle),
which runs the agent: tools, gates, sessions, streaming, memory and evals. This plugin adds the
Sylius commerce layer.

## What you get

- **Grounded in the catalog**: The assistant can only act on products a tool returned in the
  same conversation; it never makes one up.
- **A real cart**: It adds, updates and removes lines in the Sylius cart of the current session,
  and the card's "Add" button goes through the same checks as the model.
- **Rich answers**: Product carousels, comparisons, plans, guides, order status and checkout
  cards, streamed as they are written.
- **Shipping quoted like the checkout**: Through Sylius' shipping methods and calculators, so
  any carrier the store has installed quotes too.
- **Policies and orders**: Answers from the store's Markdown files, and the signed-in customer's
  orders.
- **Memory across visits**: What the shopper said they like, kept per guest or customer and
  moved to the account on sign-in.
- **An admin section**: Conversations with their transcript, and statistics on carts, orders,
  assisted revenue and AI spend.
- **An admin API**: Conversations and their messages, read-only, on Sylius' API.
- **Spend under control**: Per-session, per-client and daily budgets, and rate limits.

## Tools

| Capability | Tools | Backed by |
|---|---|---|
| Catalog | `search_products`, `get_product_details` | The catalog through Doctrine, or another reader behind `CatalogReaderInterface` |
| Cart | `get_cart`, `add_to_cart`, `update_cart_item`, `remove_from_cart`, `checkout` | The Sylius cart of the current session |
| Orders | `get_orders`, `get_order_status` | The signed-in customer's orders |
| Knowledge | `search_knowledge` | Markdown policies and guides, or another source of the core's |
| Fulfillment | `get_fulfillment_options` | Sylius shipping methods, quoted like the checkout |

## Documentation

The full documentation lives in [`docs/`](docs/index.md), a VitePress site (`npm run docs:dev` in `docs/`):

- 📦 **[Installation](docs/getting-started/installation.md)** - Bundles, routes, assets and the model
- 📚 **[Teaching the assistant](docs/teaching/index.md)** - Rules, knowledge, buying guides and the selling style
- 💸 **[Spend caps and limits](docs/operations/spend.md)** - Budgets, rate limits and the contact card
- 🧩 **[Extending](docs/extending/index.md)** - Replacing a part, knowledge sources and theming the widget, without touching `vendor/`
- ⚙️ **[Configuration reference](docs/configuration/reference.md)** - Every option

To work on the plugin itself, see [Contributing](CONTRIBUTING.md). What changed in each version is in
the [Changelog](CHANGELOG.md).

## Compatibility

| Plugin | Sylius    | PHP             | Symfony | Database           |
| ------ | --------- | --------------- | ------- | ------------------ |
| `^0.1` | 2.2 · 2.3 | 8.2 · 8.3 · 8.4 | 7.4     | MySQL · PostgreSQL |

Symfony 7.3 or later is required by Symfony AI, which the model adapters use. The model is Claude
or OpenAI's, per role; the conversation goes to that provider (see
[Privacy](docs/operations/privacy.md)).

## Credits

This plugin is maintained by [Odiseo](https://odiseo.io/en?utm_source=github&utm_medium=readme&utm_campaign=sylius-shopping-assistant-plugin).
Want us to help you with this plugin or any Sylius project?
[Get in touch](https://odiseo.io/en/contact-us?utm_source=github&utm_medium=readme&utm_campaign=sylius-shopping-assistant-plugin).

## License

MIT, see [LICENSE](LICENSE).
