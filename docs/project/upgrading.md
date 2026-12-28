---
description: "How to update the plugin, and Pro with it."
---

# Upgrading

```bash
composer update odiseoteam/sylius-shopping-assistant-plugin odiseoteam/ai-conversational-agent-bundle
bin/console doctrine:migrations:migrate
yarn install --force && yarn build
```

With [Pro](/pro/index.md), update both packages together: they're released with the same version numbers.

## Before you update

1. **Read the [changelog](https://github.com/odiseoteam/sylius-shopping-assistant-plugin/blob/master/CHANGELOG.md)**
   of every version between yours and the new one. Until 1.0, a minor version (0.8 → 0.9) may change
   the configuration or an interface, and the changelog says how to adapt.
2. **Check what you copied.** A rewritten selling style preset, a copy of a skill or an overridden
   template doesn't get the new version's changes: compare it with the new one.
3. **Run your [evals](/teaching/evals.md)** before and after, against the same model.

## Keep your changes out of vendor/

Composer replaces `vendor/odiseoteam/sylius-shopping-assistant-plugin` on every update. A change made
there is lost without a warning. Everything the plugin lets you change lives in your own project:
see [Extending](/extending/index.md).

## Pinning

Require a minor range, so `composer update` brings fixes but not a minor version you haven't read
about:

```json
"odiseoteam/sylius-shopping-assistant-plugin": "~0.8.0"
```
