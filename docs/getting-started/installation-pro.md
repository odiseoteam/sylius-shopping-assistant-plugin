---
title: Installing Pro
description: "Install Shopping Assistant Pro together with the free plugin, or add it to a store that already has the free one."
---

# Installing Pro

[Shopping Assistant Pro](/pro/index.md) and the free plugin, in one go, on a store that meets the
[requirements](./requirements.md), with [Pro's](./requirements.md#pro). Every step ends with a check: run it
before the next one.

Working with Claude Code, Cursor or another coding agent? [Give it this prompt](./with-ai.md#pro).

::: tip Already have the free plugin?
Do steps 1 and 2, then only what's marked `Pro` in the others. Skip step 6.
:::

## 1. Add Odiseo's private repository

Pro is served from Odiseo's own Composer repository, with the credentials of your license:

```bash
composer config repositories.odiseo composer https://distribution.odiseo.io
composer config http-basic.distribution.odiseo.io <your-username> <your-password>
```

The first command adds a `repositories` entry to `composer.json` (no secret in it). The second writes
the credentials to `auth.json`: **add `/auth.json` to your `.gitignore`** and never commit it. In CI
or on a server, set them in the `COMPOSER_AUTH` environment variable instead.

**Check**: `composer show --available odiseoteam/sylius-shopping-agent-plugin` lists the versions. A `401`
or `403` means the credentials are wrong.

## 2. Require the packages

With the Symfony AI bridge of the provider you'll use, Claude here:

```bash
composer require --no-scripts odiseoteam/sylius-shopping-agent-plugin symfony/ai-bundle symfony/ai-anthropic-platform
```

`odiseoteam/sylius-shopping-agent-plugin` is Pro's package, and brings the free plugin,
`odiseoteam/sylius-shopping-assistant-plugin`. `--no-scripts` leaves the cache alone until both are
configured: the application doesn't boot between this step and step 5.

**Check**: `composer show 'odiseoteam/sylius-shopping-*'` prints both packages, with the same version.

## 3. Register the bundles

Flex adds some of them, but not `OdiseoAiConversationalAgentBundle`. Add what's missing, with Pro after
the free plugin:

```php
// config/bundles.php
return [
    // ...
    Symfony\AI\AiBundle\AiBundle::class => ['all' => true],
    Odiseo\AiConversationalAgentBundle\Bridge\Symfony\OdiseoAiConversationalAgentBundle::class => ['all' => true],
    Odiseo\SyliusShoppingAssistantPlugin\OdiseoSyliusShoppingAssistantPlugin::class => ['all' => true],
    Odiseo\SyliusShoppingAgentPlugin\OdiseoSyliusShoppingAgentPlugin::class => ['all' => true], // Pro
];
```

**Check**: the four lines are there, each one once, and Pro's is after the free plugin's.

## 4. Import the routes

<!--@include: ../parts/routes.md-->

```yaml
# Pro: config/routes/odiseo_sylius_shopping_agent.yaml
odiseo_shopping_agent:
    resource: "@OdiseoSyliusShoppingAgentPlugin/config/routes/shop.yaml"

odiseo_shopping_agent_admin:
    resource: "@OdiseoSyliusShoppingAgentPlugin/config/routes/admin.yaml"
    prefix: '/%sylius_admin.path_name%'
```

They're checked with the configuration, in the next step.

## 5. Configure the plugins

<!--@include: ../parts/config.md-->

```yaml
# Pro: config/packages/odiseo_sylius_shopping_agent.yaml
imports:
    - { resource: "@OdiseoSyliusShoppingAgentPlugin/config/config.yaml" }
```

Pro's own settings go in the first file, under the same `odiseo_sylius_shopping_assistant` key.

<!--@include: ../parts/env.md-->

**Check**: the application boots again, and lists the routes of both plugins:

```bash
rm -rf var/cache/*   # cache:clear alone can keep translations from before the plugin
bin/console cache:clear
bin/console debug:router | grep -E '/agent|shopping-assistant'
```

## 6. Connect the model

<!--@include: ../parts/model.md-->

With Pro, each channel can also save its own key in the admin.

**Check**: step 9 talks to the model. Don't print the key to check it.

## 7. Create the tables

The migrations of both plugins (`Pro`: run this again if you already had the free one) ship for MySQL and
PostgreSQL. They only create the plugins' own tables, but the command also runs any other migration the
store has pending: see which ones first.

```bash
bin/console doctrine:migrations:list
bin/console doctrine:migrations:migrate   # --no-interaction skips its question
```

There's one migration per database: the PostgreSQL one "did not result in any SQL statements" on MySQL,
and the other way round. The version the command ends with can be another plugin's.

**Check**: `bin/console doctrine:migrations:up-to-date` says there's nothing left to run.

## 8. Add the assets to the build

```json
// package.json, under "dependencies"
"@odiseoteam/sylius-shopping-assistant-plugin": "file:vendor/odiseoteam/sylius-shopping-assistant-plugin/assets/shop"
```

```json
// Pro: package.json, under "dependencies"
"@odiseoteam/sylius-shopping-agent-plugin": "file:vendor/odiseoteam/sylius-shopping-agent-plugin/assets/shop",
"@odiseoteam/sylius-shopping-agent-plugin-admin": "file:vendor/odiseoteam/sylius-shopping-agent-plugin/assets/admin",
"easymde": "^2.21.0"
```

```json
// assets/shop/controllers.json, under "controllers"
"@odiseoteam/sylius-shopping-assistant-plugin": {
    "agent-chat": { "enabled": true, "fetch": "eager" }
}
```

```json
// Pro: assets/shop/controllers.json, under "controllers"
"@odiseoteam/sylius-shopping-agent-plugin": {
    "agent-handoff": { "enabled": true, "fetch": "eager" }
}
```

```json
// Pro: assets/admin/controllers.json, under "controllers"
"@odiseoteam/sylius-shopping-agent-plugin-admin": {
    "char-counter": { "enabled": true, "fetch": "lazy" },
    "markdown-editor": { "enabled": true, "fetch": "lazy", "autoimport": {
        "easymde/dist/easymde.min.css": true,
        "@odiseoteam/sylius-shopping-agent-plugin-admin/styles/markdown-editor.css": true
    } }
}
```

```js
// assets/shop/entrypoint.js
import '@odiseoteam/sylius-shopping-assistant-plugin/styles/agent-chat.scss';
import '@odiseoteam/sylius-shopping-agent-plugin/styles/agent-handoff.scss'; // Pro
```

If the shop has its own stylesheet, import the two styles there instead, in the same order. The admin
controllers give it the character counters and the Markdown editor
([EasyMDE](https://github.com/Ionaru/easy-markdown-editor)) of the knowledge documents.

<!--@include: ../parts/build.md-->

**Check**: the build ends with no error, and each of these finds a file:

```bash
grep -rl agent-chat:card public/build --include='*.js'   # the widget, from controllers.json
grep -rl agent-chat public/build --include='*.css'       # its styles, from entrypoint.js
grep -rl agent-handoff public/build --include='*.css'    # Pro: the handoff card
grep -rl markdown-editor public/build --include='*.js'   # Pro: the admin
```

A "Critical dependency" warning from `typo-js` is harmless: it comes with EasyMDE.

## 9. Try it

<!--@include: ../parts/try.md-->

The admin menu has a **Shopping Assistant** section, with **Statistics**, **Conversations**,
**Handoffs**, **Configuration**, **Rules** and **Knowledge**.

## 10. Prepare it for your store

<!--@include: ../parts/prepare.md-->

With Pro, the policies and the guides can also be written [in the admin](/teaching/admin.md), without files.

## Next

1. [Your first conversation](./first-conversation.md), and what to do before going live.
2. [Handing off to a person](/features/handoff.md): nothing is handed off until you set a route.
3. [Editing in the admin](/teaching/admin.md): each channel's configuration, the rules and the knowledge.
4. [Selling on WhatsApp](/features/whatsapp.md).

In production, handoff notices and WhatsApp need a [Messenger worker](./requirements.md#pro).

## Coming from 0.7

Up to 0.7 this package held the whole assistant; since 0.8 it requires the free plugin. The names that
changed (configuration key, classes, translations, environment variables, assets, migrations) are in
its changelog, `vendor/odiseoteam/sylius-shopping-agent-plugin/CHANGELOG.md`, with the steps for a
store that already runs it.
