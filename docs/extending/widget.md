---
description: "Theme the widget, change its texts, templates and hooks, and measure the chat."
---

# The widget

## Theming

The widget's styles come from `--sa-*` custom properties (colors, radii, motion). Redefine them on
`:root` after importing the plugin's stylesheet. The ones a shop usually touches:

| Property | Default | What it is |
| --- | --- | --- |
| `--sa-primary` | The shop's `--bs-primary`, else Sylius' green | Buttons, badges, focus rings |
| `--sa-on-primary` | `#131718` | Text on a primary fill; `#fff` for a dark primary |
| `--sa-bubble` | `#efefef` | The customer's messages |
| `--sa-foot` | `#f6f6f5` | The band under the conversation that holds the composer |
| `--sa-width-docked`, `--sa-width-wide`, `--sa-height` | `480px`, `880px`, `800px` | The window, and the window widened |
| `--sa-launcher-right`, `--sa-launcher-bottom` | `28px` (`16px` on mobile) | The launcher's distance to the corner |
| `--sa-launcher-bg`, `--sa-launcher-bg-hover`, `--sa-launcher-ink`, `--sa-launcher-border` | From the widget's ink | The launcher's background, hover, text and border |
| `--sa-launcher-badge-bg`, `--sa-launcher-badge-ink` | White, with the ink | The round badge with its icon |

```scss
@import "~@odiseoteam/sylius-shopping-assistant-plugin/styles/agent-chat";

:root {
  --sa-primary: #1e84be;
  --sa-on-primary: #fff;
}
```

A shop with its own fixed bar raises the launcher while the bar is on screen, such as a sticky "Add to
cart" on mobile:

```scss
@media (max-width: 767.98px) {
  body:has(.sticky-add-to-cart) { --sa-launcher-bottom: 84px; }
}
```

Check every card with the [showcase](/getting-started/first-conversation.md#every-card-without-a-model-call).

## Texts

Every text the customer reads is a translation under `odiseo_shopping_assistant.shop.*`. Override any of
them in your `translations/messages.<locale>.yaml`:

```yaml
odiseo_shopping_assistant:
    shop:
        widget:
            launcher: 'Ask our assistant'
            chips:
                first: 'Help me choose a gift'
```

The starter chips are `chips.first` to `chips.fourth`.

::: info Pro
[Pro](/pro/index.md) sets the name, the welcome and the starter chips per channel and language,
[in the admin](/teaching/admin.md#configuration).
:::

## The nudge

A few seconds into a product or a category page, a bubble over the launcher offers help:
`odiseo_shopping_assistant.shop.widget.nudge.text`. Opening the chat or its X hides it for the rest of
the visit. Translate it to an empty string to turn it off.

## Twig hooks

The widget mounts on the `sylius_shop.base.offcanvas` hook as `agent_chat`: disable it or swap its
template there.

### Notes under the composer

The widget shows nothing under the composer. The `odiseo_shopping_assistant.shop.widget.foot` hook is
there for your notes, such as a disclaimer or a link to your privacy policy:

```yaml
sylius_twig_hooks:
    hooks:
        'odiseo_shopping_assistant.shop.widget.foot':
            disclaimer:
                template: 'shop/assistant/disclaimer.html.twig'
```

### When the assistant is off

`odiseo_shopping_assistant_enabled()` is false for a session kept out by a
[restricted launch](/operations/restricted-launch.md), and while the daily or monthly cap is reached. Use it to show your own chat instead:

```twig
{% if not odiseo_shopping_assistant_enabled() %}
    {{ include('shop/fallback_chat.html.twig') }}
{% endif %}
```

## Overriding templates

The templates live under `templates/shop/` and `templates/admin/` of the plugin. Override one the
Symfony way, such as the launcher's icon, a chat bubble by default:

```
templates/bundles/OdiseoSyliusShoppingAssistantPlugin/shop/launcher_icon.html.twig
```

Or the activity indicator shown while the assistant works, `shop/activity_indicator.html.twig`. The
conversation opens with the shop's logo from Sylius' `@SyliusShop/shared/logo.html.twig`, so a shop
that overrides its logo there has it in the widget too.

Prefer a hook or a CSS property to a template override when one does the job: an overridden template
no longer gets the plugin's fixes.

## Measuring the chat

The widget dispatches `agent:activity` on `document` with the action in `detail`, for your analytics.
It never carries what the person wrote.

| `action` | Also in `detail` | When |
| --- | --- | --- |
| `open` | | The person opens the chat |
| `message` | `source`: `typed`, `chip` or `card` | A message goes out |
| `products_shown` | `products`: each with `product_id` and `title` | A card with products finishes, in a live reply only |
| `product_click` | `product_id`, `title` and `url` | The person follows a product's link |

A change to the cart comes in `agent:cart-updated`, with `source` `button` or `agent`, and `added`
when something went in (`product_id`, `title`, `price` and `quantity`), or null otherwise.

`product_id` is the variant's code for a product with one variant and for what goes in the cart. A
product with several shows the product's code: the person hasn't chosen one yet.

```js
document.addEventListener('agent:activity', ({ detail: { action, ...params } }) => {
  window.dataLayer?.push({ event: `agent_${action}`, ...params });
});
```
