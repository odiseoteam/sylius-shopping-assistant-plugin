# Sylius Shopping Assistant

A conversational shopping assistant for [Sylius](https://sylius.com) 2. It searches the catalog,
compares products, builds the cart, quotes shipping, answers policy questions and follows up
on orders — from a chat widget in the shop, grounded in the store's own data.

Built on [`odiseoteam/ai-conversational-agent-bundle`](https://github.com/odiseoteam/ai-conversational-agent-bundle), which
provides the agent loop, tool execution, gates, sessions, streaming, memory and evals. This
plugin adds what is specific to commerce over Sylius.

## What it does

| Capability | Tools | Backed by |
|---|---|---|
| Catalog | `search_products`, `get_product_details` | Doctrine |
| Cart | `get_cart`, `add_to_cart`, `update_cart_item`, `remove_from_cart`, `checkout` | The Sylius cart of the current session |
| Orders | `get_orders`, `get_order_status` | The signed-in customer's orders |
| Policies | `search_policies` | Markdown pages |
| Fulfillment | `get_fulfillment_options` | Sylius shipping methods, quoted like the checkout |

The widget renders product carousels, comparisons, plans, guides and order cards; a card's
"add" button goes through the same gates as the model. The assistant never invents a product:
every id it acts on must have come back from a tool in the conversation.

## Requirements

- PHP 8.2+, Sylius 2.0
- An Anthropic API key (`symfony/ai-anthropic-platform` is wired by the bundle)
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
        # The routes live under /agent; to move them, import the bundle's and the plugin's
        # files yourself with the prefix you want.

    odiseo_sylius_shopping_assistant_admin:
        resource: "@OdiseoSyliusShoppingAssistantPlugin/config/routes/admin.yaml"
        prefix: '/%sylius_admin.path_name%'

    when@dev:
        odiseo_sylius_shopping_assistant_showcase:
            resource: "@OdiseoSyliusShoppingAssistantPlugin/config/routes_dev.yaml"
    ```

3. Configure the plugin in `config/packages/odiseo_sylius_shopping_assistant.yaml`. One file: the
   runtime sections (`identity`, `models`, `budgets`, `memory`, `latency`, `fence`, `sessions`, `conversations`,
   `evals_dir`, and the core keys of `limits`) are forwarded to the underlying
   `odiseo_ai_conversational_agent` bundle, so you never write its config yourself. Every option has a neutral
   default; the grounding lexicon is what makes the assistant reach for the policy and order
   tools when a customer asks in their own language:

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
            timezone: 'America/Argentina/Buenos_Aires'
        search_notes: 'Prices are in ARS. Product attributes go in filters.attributes under the name the product page uses.'
        grounding:
            policy_terms: [devolución, reembolso, garantía, envío gratis]
            policy_cues: ['?', cómo, puedo, cuánto]
            order_terms: [pedido, envío, seguimiento]
            order_cues: ['?', dónde, cuándo, estado]
            product_id_patterns: ['\b\d{9,13}\b']
    ```

    The import brings the admin, under its own "Shopping Assistant" section of the menu:
    statistics for a period (conversations, carts, orders, assisted revenue, AI spend) and the
    grid and detail of the conversations.

    Run `bin/console config:dump-reference odiseo_sylius_shopping_assistant` for the plugin's tree and
    `config:dump-reference odiseo_ai_conversational_agent` for the forwarded sections.

4. The plugin registers four Doctrine entities as Sylius resources — conversation, message,
   memory fact, spend entry — that implement the core's ORM stores; run
   `bin/console doctrine:migrations:diff` and migrate. A store that wants its own subclass
   (to add a field, relate to something else) overrides `odiseo_sylius_shopping_assistant.resources.<name>.classes.model`
   with a class extending the plugin's entity; the core follows automatically.

5. Add the widget to the shop build. In `package.json`:

    ```json
    "@odiseoteam/sylius-shopping-assistant-plugin": "file:vendor/odiseoteam/sylius-shopping-assistant-plugin/assets"
    ```

    In `assets/shop/controllers.json`:

    ```json
    "@odiseoteam/sylius-shopping-assistant-plugin": { "agent-chat": { "enabled": true, "fetch": "eager" } }
    ```

    And in the shop stylesheet: `@import "~@odiseoteam/sylius-shopping-assistant-plugin/styles/agent-chat";`.
    The widget is mounted on the `sylius_shop.base.offcanvas` hook. Its colours, radii and
    motion come from `--sa-*` custom properties: redefine them on `:root` after the import to
    match the shop's identity.

6. Set the environment: `ANTHROPIC_API_KEY`, and the shop's PHP sessions must be shared by every
   container that serves `/agent/*` (the cart lives in the session).

## Texts and translations

Every customer-facing string lives in one domain, `OdiseoSyliusShoppingAssistant` (`translations/`,
`en` and `es`): the widget, the cards, the tool labels and the error texts. Override any of them
with a file of the same name in your app's `translations/`. Server errors travel as
`{code, message}`; the widget shows `error.http.<code>` from that domain and falls back to the
neutral message the response carried.

## Policies

Drop Markdown files in `policies_dir` (default `config/shopping_assistant/policies`), with optional
front matter:

```markdown
---
id: returns
title: Cambios y devoluciones
url: /cambios-y-devoluciones
---
Tenés 30 días desde la entrega...
```

## Showcase

In `dev`, `GET /agent/showcase` renders every card over real products with no model call. Point
`showcase.fixture` at a JSON listing product ids of your catalog (see `config/shopping_assistant/showcase.json`
in the reference store).

## Console

`bin/console agent:chat` talks to the assistant from the terminal, with a real cart.

`bin/console agent:prune` drops the conversations past `conversations.retention_days` (180 by
default) and the memory past `memory.retention_days`; `--dry-run` only counts. Run it daily.

## Development

```bash
make install   # composer install
make check     # php-cs-fixer, phpstan, phpunit
```

The unit suite runs on in-memory doubles. An integration suite over a Sylius test application
is planned.

