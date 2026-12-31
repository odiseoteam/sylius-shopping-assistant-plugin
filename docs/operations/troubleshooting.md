---
description: "What to check when the widget does not show, the model does not answer or the cart empties."
---

# Troubleshooting

## The widget doesn't show

| Check | Why |
| --- | --- |
| `access.restricted` | Restricted, only a session that came in with the token sees it ([Restricted launch](./restricted-launch.md)) |
| The daily and monthly caps | While one is reached the widget isn't rendered ([Spend caps](./spend.md#when-a-cap-is-reached)) |
| Symfony's debug toolbar, in `dev` | On a narrow window it covers the launcher: close it |
| The shop assets | The widget's controller and stylesheet must be in the build ([Installation](/getting-started/installation.md#_7-add-the-widget-to-the-build)) |
| A theme that removes `sylius_shop.base.offcanvas` | The widget mounts on that hook |
| **Assistant on** in the channel's configuration, with [Pro](/teaching/admin.md#general) | Off, the channel shows no widget |

## The widget shows keys instead of texts

Texts like `odiseo_shopping_assistant.shop.widget.launcher` mean Symfony kept the translations it cached
before the plugin was installed. Delete the cache and build it again:

```bash
rm -rf var/cache/*
bin/console cache:clear
```

## The assistant shows the contact card at once

It isn't set up: the turn model has no platform or no API key. Check the platform bridge is installed
and its key is set ([Connecting the model](/getting-started/model.md)). With Pro, check the channel's API
key in the admin too.

## `agent:chat` says the credential was rejected {#credential-rejected}

The API key is empty or wrong. Set it in `.env.local` or the server's environment, and check that no
other file overrides it.

## The cart empties, or the assistant doesn't see it

Every container that serves `/agent/*` must share the shop's PHP sessions: the cart lives there.

## It answers a policy without reading it

Fill the [grounding lexicon](/configuration/reference.md#grounding) in your customers' language.

## It finds the wrong products

Check what a search returns for the product: the assistant only knows that. Make choosing criteria
attributes, and say how to search your catalog in `search_notes`
([Where to improve what](/teaching/index.md#catalog-data)).

## Links in the console point to localhost

Set [`console_host`](./console.md#agent-chat) to your shop's host.

## The container fails to build

The plugin validates its configuration when the container is built: an unknown selling style
preset, a text over its limit, a contact link that isn't `https:`, `mailto:` or `tel:`. The error
names the option.

## With Pro

- [Handoff notices aren't sent](/features/handoff.md#notices-aren-t-sent)
- [WhatsApp doesn't answer](/features/whatsapp.md#it-doesn-t-answer)
- [A knowledge file change doesn't show](/teaching/admin.md#a-file-change-doesn-t-show)
