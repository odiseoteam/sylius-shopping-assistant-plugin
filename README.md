<p align="center">
    <a href="https://odiseo.io/en/products/sylius-plugins?utm_source=github&utm_medium=readme&utm_campaign=sylius-shopping-assistant-plugin" target="_blank">
        <img src="docs/public/shopping-assistant-og.png" alt="Odiseo Sylius Shopping Assistant" width="1280" />
    </a>
</p>
<p align="center">
    <a href="https://packagist.org/packages/odiseoteam/sylius-shopping-assistant-plugin"><img src="https://img.shields.io/packagist/v/odiseoteam/sylius-shopping-assistant-plugin.svg?style=flat-square" alt="Version" /></a>
    <a href="https://packagist.org/packages/odiseoteam/sylius-shopping-assistant-plugin"><img src="https://img.shields.io/packagist/dt/odiseoteam/sylius-shopping-assistant-plugin.svg?style=flat-square" alt="Downloads" /></a>
    <a href="https://github.com/odiseoteam/sylius-shopping-assistant-plugin/actions/workflows/build.yaml"><img src="https://img.shields.io/github/actions/workflow/status/odiseoteam/sylius-shopping-assistant-plugin/build.yaml?branch=master&style=flat-square" alt="Build status" /></a>
    <img src="https://img.shields.io/badge/sylius-2.2%20%7C%202.3-1abb9c?style=flat-square" alt="Sylius versions" />
    <img src="https://img.shields.io/packagist/dependency-v/odiseoteam/sylius-shopping-assistant-plugin/php?style=flat-square" alt="PHP version" />
    <a href="LICENSE"><img src="https://img.shields.io/packagist/l/odiseoteam/sylius-shopping-assistant-plugin.svg?style=flat-square" alt="License" /></a>
</p>

## Introduction

An AI shopping assistant for Sylius 2. From a chat in the shop, customers ask in their own words, and it
finds products, compares them, fills the cart, quotes shipping, answers the store's policies and tracks
orders, with Claude or OpenAI and your own API key.

### What makes this plugin different?

- ✅ **Grounded in the catalog** - It only acts on products a tool returned in the same conversation; it never makes one up
- ✅ **A real cart** - It adds, updates and removes lines in the Sylius cart of the session, up to the checkout
- ✅ **Rich answers** - Product carousels, comparisons, plans, guides, order status and checkout cards, streamed as they are written
- ✅ **Shipping quoted like the checkout** - Through Sylius' shipping methods and calculators, so any carrier the store has installed quotes too
- ✅ **Your policies and guides** - Answers from Markdown files, and buying guides that tell it what to ask before it recommends
- ✅ **Memory across visits** - What the shopper said they like, kept per guest or customer and moved to the account on sign-in
- ✅ **Spend under control** - Caps per conversation, visitor, day and month, and rate limits
- ✅ **Conversations and sales in the admin** - Every transcript, and statistics on carts, orders, assisted revenue and AI spend

<details open>
<summary>
 Screenshots
</summary> <br />

<p align="center">
    <a href="https://docs.shopping-assistant.odiseo.io/features/assistant">
        <img src="docs/public/images/chat.png" alt="The assistant recommending t-shirts in the shop" width="820" />
    </a>
</p>

<table>
    <tr>
        <td width="50%" align="center">
            <a href="https://docs.shopping-assistant.odiseo.io/features/assistant#cards"><img src="docs/public/images/comparison.png" alt="A comparison of two products" /></a>
            <br /><sub><b>Comparison:</b> Two products side by side, with a recommendation</sub>
        </td>
        <td width="50%" align="center">
            <a href="https://docs.shopping-assistant.odiseo.io/features/assistant#cart"><img src="docs/public/images/checkout.png" alt="The cart before the checkout" /></a>
            <br /><sub><b>Cart:</b> The Sylius cart, ready to check out</sub>
        </td>
    </tr>
    <tr>
        <td width="50%" align="center">
            <a href="https://docs.shopping-assistant.odiseo.io/features/conversations"><img src="docs/public/images/conversation.png" alt="A conversation in the admin" /></a>
            <br /><sub><b>Conversations:</b> The transcript, and the order it led to</sub>
        </td>
        <td width="50%" align="center">
            <a href="https://docs.shopping-assistant.odiseo.io/features/conversations"><img src="docs/public/images/statistics.png" alt="The assistant's statistics in the admin" /></a>
            <br /><sub><b>Statistics:</b> Carts, orders, assisted revenue and AI spend</sub>
        </td>
    </tr>
</table>

</details>

## Getting Started

### Install it in 5 steps ⚡

1. ✅ Require the plugin
2. ✅ Register the bundles, and import the routes and the configuration
3. ✅ Connect Claude or OpenAI
4. ✅ Run the migrations
5. ✅ Add the widget to the build

**[👉 Follow the installation guide](https://docs.shopping-assistant.odiseo.io/getting-started/installation)**

### Quick Example

```bash
composer require --no-scripts \
    odiseoteam/sylius-shopping-assistant-plugin \
    symfony/ai-bundle symfony/ai-anthropic-platform
```

Once the remaining steps are done, talk to it from the terminal, with a real cart, or open the shop:

```bash
bin/console agent:chat
```

> [!IMPORTANT]
> `--no-scripts` is on purpose: the application doesn't boot until the bundles and the configuration are in place.

### Install it with an AI agent 🤖

Paste this in Claude Code, Cursor or another coding agent, at the root of your store:

```text
Install the Sylius Shopping Assistant in this store.
Follow the prompt for the free plugin in
https://docs.shopping-assistant.odiseo.io/getting-started/with-ai.md
```

## What it can do

The assistant only knows what its tools return. Each one reads or changes the store through Sylius:

| Capability | Tools | Backed by |
| --- | --- | --- |
| **Catalog** | `search_products`, `get_product_details` | Your catalog, through Doctrine |
| **Cart** | `get_cart`, `add_to_cart`, `update_cart_item`, `remove_from_cart`, `checkout` | The Sylius cart of the session |
| **Orders** | `get_orders`, `get_order_status` | The signed-in customer's orders |
| **Knowledge** | `search_knowledge` | Your policies and guides, in Markdown |
| **Fulfillment** | `get_fulfillment_options` | Sylius shipping methods, quoted like the checkout |

Every one can be replaced with your own service. The agent runs on
[`odiseoteam/ai-conversational-agent-bundle`](https://github.com/odiseoteam/ai-conversational-agent-bundle),
our open source core for conversational agents in Symfony.

**[Learn more about what it does →](https://docs.shopping-assistant.odiseo.io/features/assistant)**

## Shopping Assistant Pro

**Shopping Assistant Pro** is the paid add-on that builds on this plugin, for the team that runs the store:

- 🧑‍💼 **Handoff to a person** - A reference for the customer, and the case with its summary in a queue in the admin
- 💬 **WhatsApp** - The same assistant selling on a WhatsApp Business number
- 🎛️ **Rules and knowledge in the admin** - With drafts and versions, without a deploy
- 🏬 **Settings per channel** - Model, API key, caps, voice and selling style
- 🔎 **Elasticsearch and Sylius CMS** - Search on your index, and answers from your CMS pages

**[👉 Compare Free and Pro](https://docs.shopping-assistant.odiseo.io/pro/)** · **[Get Shopping Assistant Pro](https://odiseo.io/en/contact-us?utm_source=github&utm_medium=readme&utm_campaign=sylius-shopping-assistant-plugin)**

## Documentation

The full documentation lives at **[docs.shopping-assistant.odiseo.io](https://docs.shopping-assistant.odiseo.io)**,
also as Markdown for AI agents, starting at [`llms.txt`](https://docs.shopping-assistant.odiseo.io/llms.txt):

- 🤔 **[Is it for your store?](https://docs.shopping-assistant.odiseo.io/getting-started/is-it-for-you)** - What it's good for, and what it costs to run
- 📦 **[Installation](https://docs.shopping-assistant.odiseo.io/getting-started/installation)** - Step by step, with a check after each one
- 🤖 **[Connecting the model](https://docs.shopping-assistant.odiseo.io/getting-started/model)** - Claude, OpenAI or both
- 📚 **[Teaching the assistant](https://docs.shopping-assistant.odiseo.io/teaching/)** - Rules, knowledge, buying guides, the selling style and evals
- 💸 **[Spend caps and limits](https://docs.shopping-assistant.odiseo.io/operations/spend)** - Budgets, rate limits and the contact card
- 🔒 **[Privacy](https://docs.shopping-assistant.odiseo.io/operations/privacy)** - What goes to the model's provider, and what is stored
- ⚙️ **[Configuration reference](https://docs.shopping-assistant.odiseo.io/configuration/reference)** - Every key under `odiseo_sylius_shopping_assistant`
- 🧩 **[Extending](https://docs.shopping-assistant.odiseo.io/extending/)** - Replacing a part, knowledge sources and theming the widget
- 🚑 **[Troubleshooting](https://docs.shopping-assistant.odiseo.io/operations/troubleshooting)** - The widget doesn't show, the model doesn't answer
- 📝 **[Changelog](CHANGELOG.md)** - What changed in each version
- 🤝 **[Contributing](CONTRIBUTING.md)** - Running the test application and the suites

## Compatibility

| Plugin | Sylius | PHP | Symfony | Database | Model |
| ------ | ------ | --- | ------- | -------- | ----- |
| `^0.8` | 2.2 · 2.3 | 8.2 · 8.3 · 8.4 | 7.4 | MySQL · PostgreSQL | Claude · OpenAI |

The plugin is in `0.x`: a minor version may change the configuration or an interface until `1.0`.

## Professional Support

This plugin is maintained by [Odiseo](https://odiseo.io/en?utm_source=github&utm_medium=readme&utm_campaign=sylius-shopping-assistant-plugin). Need help with it, or with any Sylius project?

- 🎬 **[Live demo](https://odiseo.io/en/contact-us?utm_source=github&utm_medium=readme&utm_campaign=sylius-shopping-assistant-plugin)** - A live walkthrough of the free plugin and Shopping Assistant Pro
- 🛠️ **[Sylius development](https://odiseo.io/en/contact-us?utm_source=github&utm_medium=readme&utm_campaign=sylius-shopping-assistant-plugin)** - Help with this plugin or any Sylius project
- 🏪 **[Multi-vendor marketplace](https://odiseo.io/en/products/sylius-marketplace-plugin?utm_source=github&utm_medium=readme&utm_campaign=sylius-shopping-assistant-plugin)** - Turn your Sylius store into a marketplace
- 🔌 **[More Sylius plugins](https://odiseo.io/en/products/sylius-plugins?utm_source=github&utm_medium=readme&utm_campaign=sylius-shopping-assistant-plugin)** - Browse all our Sylius plugins

## License

[MIT](LICENSE).
