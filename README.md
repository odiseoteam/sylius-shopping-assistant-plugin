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
- An Anthropic API key, used through `symfony/ai-bundle` and `symfony/ai-anthropic-platform`
- Node/Yarn with Webpack Encore for the widget assets

## Installation

```bash
composer require odiseoteam/sylius-shopping-assistant-plugin symfony/ai-bundle symfony/ai-anthropic-platform
```

1. Register the bundles in `config/bundles.php`:

    ```php
    Odiseo\AiConversationalAgentBundle\Bridge\Symfony\OdiseoAiConversationalAgentBundle::class => ['all' => true],
    Odiseo\SyliusShoppingAssistantPlugin\OdiseoSyliusShoppingAssistantPlugin::class => ['all' => true],
    ```

    `Symfony\AI\AiBundle\AiBundle` must be registered too; Flex does it on `composer require`.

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
        shipping:
            pickup_methods: [store_pickup]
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
   fact and spend entry. Their migrations ship in `src/Migrations`, for MySQL and PostgreSQL:
   `bin/console doctrine:migrations:migrate` creates the tables.

    To add fields, extend the plugin's entity, set it in
    `odiseo_sylius_shopping_assistant.resources.<name>.classes.model` and migrate the difference;
    the core picks it up.

5. Add the widget to the shop build. In `package.json`:

    ```json
    "@odiseoteam/sylius-shopping-assistant-plugin": "file:vendor/odiseoteam/sylius-shopping-assistant-plugin/assets/shop"
    ```

    In `assets/shop/controllers.json`:

    ```json
    "@odiseoteam/sylius-shopping-assistant-plugin": { "agent-chat": { "enabled": true, "fetch": "eager" } }
    ```

    In the shop stylesheet: `@import "~@odiseoteam/sylius-shopping-assistant-plugin/styles/agent-chat";`.

    The widget mounts on the `sylius_shop.base.offcanvas` hook. To match your shop, redefine
    the `--sa-*` custom properties (colors, radii, motion) on `:root` after the import.

6. Connect Claude. Configure the Anthropic platform, e.g. in `config/packages/ai.yaml`:

    ```yaml
    ai:
        platform:
            anthropic:
                api_key: '%env(ANTHROPIC_API_KEY)%'
    ```

    Then set `ANTHROPIC_API_KEY` in `.env.local` or the server environment. Without the
    platform the assistant has no model to talk to.

    Every container that serves `/agent/*` must share the shop's PHP sessions, because the
    cart lives there.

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

## Replacing a part

Services are registered as `odiseo_sylius_shopping_assistant.*`. To replace a part, alias its
interface to your own service: `Catalog\CatalogReaderInterface`, `Policy\PolicyReaderInterface`,
`Cart\CartOperatorInterface`, `Order\OrderReaderInterface`, `Order\TrackingUrlResolverInterface`,
`Shipping\FulfillmentReaderInterface`, `Shipping\PostalCodeHintInterface` or
`Context\ShopperContextInterface`.

## Development

The plugin is developed against `sylius/test-application`, like other Sylius plugins. With
Docker and the bundle checked out next to the plugin (`../ai-conversational-agent-bundle`):

```bash
make init            # install, build the test application's assets, start the stack
make database-reset  # test application database with migrations
make load-fixtures
make static          # ecs, phpstan, deptrac, composer-dependency-analyser
make phpunit         # unit, integration and functional suites
make vitest          # the widget's JavaScript
make behat           # admin and shop scenarios; @javascript ones need Chrome
```

The model is never called in tests: the test application scripts its answers
(`tests/TestApplication/src/Provider/ScriptedModelProvider.php`).

