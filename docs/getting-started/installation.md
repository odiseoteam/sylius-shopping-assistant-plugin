---
description: "Install the free plugin step by step, with a check after each step."
---

# Installation

For the free plugin, on a store that meets the [requirements](./requirements.md). Every step ends with a
check: run it before the next one.

- Have a license for Pro? Follow [Installing Pro](./installation-pro.md) instead: it installs both at once.
- Working with Claude Code, Cursor or another coding agent? [Give it this prompt](./with-ai.md).

## 1. Require the plugin

With the Symfony AI bridge of the provider you'll use, Claude here:

```bash
composer require --no-scripts odiseoteam/sylius-shopping-assistant-plugin symfony/ai-bundle symfony/ai-anthropic-platform
```

`--no-scripts` leaves the cache alone until the plugin is configured: the application doesn't boot
between this step and step 4. `odiseoteam/ai-conversational-agent-bundle`, the agent runtime the plugin
is built on, comes with it.

**Check**: `composer show odiseoteam/sylius-shopping-assistant-plugin` prints its version.

## 2. Register the bundles

Flex adds some of them, but not `OdiseoAiConversationalAgentBundle`. Add what's missing:

```php
// config/bundles.php
return [
    // ...
    Symfony\AI\AiBundle\AiBundle::class => ['all' => true],
    Odiseo\AiConversationalAgentBundle\Bridge\Symfony\OdiseoAiConversationalAgentBundle::class => ['all' => true],
    Odiseo\SyliusShoppingAssistantPlugin\OdiseoSyliusShoppingAssistantPlugin::class => ['all' => true],
];
```

**Check**: the three lines are there, each one once. Their order doesn't matter.

## 3. Import the routes

<!--@include: ../parts/routes.md-->

They're checked with the configuration, in the next step.

## 4. Configure the plugin

<!--@include: ../parts/config.md-->

<!--@include: ../parts/env.md-->

**Check**: the application boots again, and lists the shop routes, under `/agent`, and the admin ones:

```bash
rm -rf var/cache/*   # cache:clear alone can keep translations from before the plugin
bin/console cache:clear
bin/console debug:router | grep -E '/agent|shopping-assistant'
```

## 5. Connect the model

<!--@include: ../parts/model.md-->

**Check**: step 8 talks to the model. Don't print the key to check it.

## 6. Create the tables

The migrations ship for MySQL and PostgreSQL. They only create the plugin's own tables, but the command
also runs any other migration the store has pending: see which ones first.

```bash
bin/console doctrine:migrations:list
bin/console doctrine:migrations:migrate   # --no-interaction skips its question
```

There's one migration per database: the PostgreSQL one "did not result in any SQL statements" on MySQL,
and the other way round. The version the command ends with can be another plugin's.

**Check**: `bin/console doctrine:migrations:up-to-date` says there's nothing left to run.

## 7. Add the widget to the build

```json
// package.json, under "dependencies"
"@odiseoteam/sylius-shopping-assistant-plugin": "file:vendor/odiseoteam/sylius-shopping-assistant-plugin/assets/shop"
```

```json
// assets/shop/controllers.json, under "controllers"
"@odiseoteam/sylius-shopping-assistant-plugin": {
    "agent-chat": { "enabled": true, "fetch": "eager" }
}
```

```js
// assets/shop/entrypoint.js
import '@odiseoteam/sylius-shopping-assistant-plugin/styles/agent-chat.scss';
```

If the shop has its own stylesheet, import it there instead, to
[theme the widget](/extending/widget.md#theming) in the same file.

<!--@include: ../parts/build.md-->

**Check**: the build ends with no error, and each of these finds a file:

```bash
grep -rl agent-chat:card public/build --include='*.js'   # the widget, from controllers.json
grep -rl agent-chat public/build --include='*.css'       # its styles, from entrypoint.js
```

## 8. Try it

<!--@include: ../parts/try.md-->

The admin menu has a **Shopping Assistant** section, with **Statistics** and **Conversations**.

## 9. Prepare it for your store

<!--@include: ../parts/prepare.md-->

Next: [Your first conversation](./first-conversation.md), and what to do before going live.
