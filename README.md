# Sylius Shopping Assistant

A shopping assistant for [Sylius](https://sylius.com) 2. From a chat widget in the shop, it
searches the catalog, compares products, fills the cart, quotes shipping, answers policy
questions and tracks orders. Every answer comes from the store's own data.

Built on [`odiseoteam/ai-conversational-agent-bundle`](https://github.com/odiseoteam/ai-conversational-agent-bundle),
which runs the agent: tools, gates, sessions, streaming, memory and evals. This plugin adds the
Sylius commerce layer.

## What it does

| Capability | Tools | Backed by |
|---|---|---|
| Catalog | `search_products`, `get_product_details` | Doctrine |
| Cart | `get_cart`, `add_to_cart`, `update_cart_item`, `remove_from_cart`, `checkout` | The Sylius cart of the current session |
| Orders | `get_orders`, `get_order_status` | The signed-in customer's orders |
| Policies | `search_policies` | Markdown files |
| Fulfillment | `get_fulfillment_options` | Sylius shipping methods, quoted like the checkout |

The widget shows product carousels, comparisons, plans, guides and order cards. The "Add"
button on a card goes through the same checks as the model. The assistant never makes up a
product: it can only act on ids a tool returned in the same conversation.

## Requirements

- PHP 8.2+, Sylius 2.0
- An Anthropic API key (the bundle wires `symfony/ai-anthropic-platform`)
- Node/Yarn with Webpack Encore for the widget assets

## Installation

```bash
composer require odiseoteam/sylius-shopping-assistant-plugin
```

1. Register the bundles in `config/bundles.php`:

    ```php
    Odiseo\AiConversationalAgentBundle\Bridge\Symfony\OdiseoAiConversationalAgentBundle::class => ['all' => true],
    Odiseo\SyliusShoppingAssistantPlugin\OdiseoSyliusShoppingAssistantPlugin::class => ['all' => true],
    ```

2. Import the routes in `config/routes.yaml`:

    ```yaml
    odiseo_sylius_shopping_assistant:
        resource: "@OdiseoSyliusShoppingAssistantPlugin/config/routes.yaml"
        # Mounted under /agent. For another prefix, import the bundle's and the plugin's files yourself.

    odiseo_sylius_shopping_assistant_admin:
        resource: "@OdiseoSyliusShoppingAssistantPlugin/config/routes/admin.yaml"
        prefix: '/%sylius_admin.path_name%'

    when@dev:
        odiseo_sylius_shopping_assistant_showcase:
            resource: "@OdiseoSyliusShoppingAssistantPlugin/config/routes_dev.yaml"
    ```

3. Configure the plugin in `config/packages/odiseo_sylius_shopping_assistant.yaml`. This is the only
   config file: the runtime sections (`identity`, `models`, `budgets`, `memory`, `latency`,
   `fence`, `sessions`, `conversations`, `evals_dir` and the core keys of `limits`) are passed
   on to the `odiseo_ai_conversational_agent` bundle. Every option has a neutral default.

    The grounding lexicon lists the words that should send the assistant to the policy and
    order tools. Write it in your customers' language:

    ```yaml
    imports:
        - { resource: "@OdiseoSyliusShoppingAssistantPlugin/config/config.yaml" }

    odiseo_sylius_shopping_assistant:
        identity:
            brand_name: 'My Store'
            assistant_name: 'the My Store assistant'
        models:
            turn: 'claude-sonnet-5'
        sessions:
            timezone: 'America/New_York'
        search_notes: 'Prices are in USD. Put product attributes in filters.attributes, named as on the product page.'
        grounding:
            policy_terms: [return, refund, warranty, free shipping]
            policy_cues: ['?', how, can, much]
            order_terms: [order, shipping, tracking]
            order_cues: ['?', where, when, status]
            product_id_patterns: ['\b\d{9,13}\b']
    ```

    The import also adds a "Shopping Assistant" section to the admin menu, with:
    - **Statistics** for a period: conversations, carts, orders, assisted revenue and AI spend.
    - **Conversations**: a grid and a detail page with the transcript.

    To see every option, run `bin/console config:dump-reference odiseo_sylius_shopping_assistant`
    for the plugin and `config:dump-reference odiseo_ai_conversational_agent` for the
    forwarded sections.

4. The plugin adds four Doctrine entities as Sylius resources: conversation, message, memory
   fact and spend entry. Run `bin/console doctrine:migrations:diff` and migrate.

    To add fields, extend the plugin's entity and set it in
    `odiseo_sylius_shopping_assistant.resources.<name>.classes.model`. The core picks it up.

5. Add the widget to the shop build. In `package.json`:

    ```json
    "@odiseoteam/sylius-shopping-assistant-plugin": "file:vendor/odiseoteam/sylius-shopping-assistant-plugin/assets"
    ```

    In `assets/shop/controllers.json`:

    ```json
    "@odiseoteam/sylius-shopping-assistant-plugin": { "agent-chat": { "enabled": true, "fetch": "eager" } }
    ```

    In the shop stylesheet: `@import "~@odiseoteam/sylius-shopping-assistant-plugin/styles/agent-chat";`.

    The widget mounts on the `sylius_shop.base.offcanvas` hook. To match your shop, redefine
    the `--sa-*` custom properties (colors, radii, motion) on `:root` after the import.

6. Set `ANTHROPIC_API_KEY`. Every container that serves `/agent/*` must share the shop's PHP
   sessions, because the cart lives there.

## Texts and translations

All shopper-facing strings live in the `OdiseoSyliusShoppingAssistant` domain (`translations/`,
`en` and `es`): widget, cards, tool labels and errors. To change one, add a file with the same
name to your app's `translations/`.

Errors arrive as `{code, message}`. The widget shows `error.http.<code>` from that domain, or
`message` when the key is missing.

## Policies

Put Markdown files in `policies_dir` (default `config/shopping_assistant/policies`). Front matter
is optional:

```markdown
---
id: returns
title: Returns and exchanges
url: /returns
---
You have 30 days from delivery to return an item...
```

## Showcase

In `dev`, `GET /agent/showcase` renders every card with real products and no model call. Set
`showcase.fixture` to a JSON file with product ids from your catalog.

## Console

- `bin/console agent:chat` chats with the assistant from the terminal, with a real cart.
- `bin/console agent:prune` deletes conversations inactive for more than
  `conversations.retention_days` (180 by default) and memory not updated in
  `memory.retention_days`. Run it daily; `--dry-run` only counts.

## Development

```bash
make install   # composer install
make check     # php-cs-fixer, phpstan, phpunit
```

The unit tests run on in-memory doubles. An integration suite on a Sylius test application is
planned.

