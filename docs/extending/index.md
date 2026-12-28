---
description: "What can be changed without touching vendor, and where."
---

# Extending

Everything is adapted from your application: configuration, translations, templates, Twig hooks,
service aliases and tagged services. No need to touch the plugin's code.

::: danger Don't edit files in vendor/
Composer replaces `vendor/odiseoteam/sylius-shopping-assistant-plugin` on every update, and your changes
are lost without a warning. Every change below lives in your own `src/`, `config/`, `templates/` and
`translations/`, so updates keep it.
:::

## What to use for what

| To change | Use | See |
| --- | --- | --- |
| Behaviour, facts, how it sells | Rules, knowledge, selling style | [Teaching the assistant](/teaching/index.md) |
| Any text the customer reads | Translations under `odiseo_shopping_assistant.*` | [The widget](./widget.md#texts) |
| How the widget looks | `--sa-*` CSS custom properties | [The widget](./widget.md#theming) |
| A template | `templates/bundles/OdiseoSyliusShoppingAssistantPlugin/` | [The widget](./widget.md#overriding-templates) |
| Where the widget mounts, or extra notes in it | Twig hooks | [The widget](./widget.md#twig-hooks) |
| How the catalog, cart, orders or shipping are read | Alias an interface to your service | [Replacing a part](./replacing-parts.md) |
| More knowledge, or your own search | A tagged service | [Knowledge sources](./knowledge-sources.md) |
| Fields on an entity | Extend it and set it as the resource model | [Replacing a part](./replacing-parts.md#adding-fields-to-an-entity) |
| Send chat activity to analytics | Browser events | [The widget](./widget.md#measuring-the-chat) |
| Reuse it in a package of your own | Extension points | [Building on it](#building-on-it) |

## What stays the plugin's

Some changes take a whole file over: a rewritten [selling style preset](/teaching/selling-style.md), a
copy of the [skills](/teaching/index.md#skills), an overridden template. They work, but your copy no longer
gets the plugin's improvements. Prefer the smallest override that does the job (a rule over a preset,
a Twig hook over a template), and check your copies on every [upgrade](/project/upgrading.md).

## Building on it

A package of your own can add to the assistant without replacing anything:

| Extension point | What it adds |
| --- | --- |
| `DependencyInjection\ConfigurationExtenderInterface` | Configuration sections, resources and services under `odiseo_sylius_shopping_assistant`. The bundle registers it in `build()` with `OdiseoSyliusShoppingAssistantExtension::addExtender()`, and goes after the plugin in `config/bundles.php` |
| `Widget\WidgetContributorInterface` | Stimulus controllers on the widget's element, with their texts and values. Autoconfigured |
| `agent-chat:card` | A browser event on the widget's element for a card the widget doesn't know: your controller draws it in `detail.node` and calls `preventDefault()` |
| `Settings\ChannelPreferencesInterface` | Whether the assistant runs on a channel, the widget's texts and the selling style. Alias it to your service |
| `Conversation\Event\GuestConversationsClaimed` | A Symfony event: a guest signed in, and their conversations moved to the account |
| `Menu\AdminMenuListener::SECTION` | The admin menu section, for your own items |

All under `Odiseo\SyliusShoppingAssistantPlugin\`. [Pro](/pro/index.md) is built on these.
