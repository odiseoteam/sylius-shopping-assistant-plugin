---
description: "Budgets per conversation, visitor, day and month, rate limits and the contact card."
---

# Spend caps and limits

Every model call is priced, and spend is capped at several levels.

## Caps

| Cap | Set in | Shared by |
| --- | --- | --- |
| Per conversation | `budgets.session_usd` (0.5) | One conversation |
| Per client | `budgets.client_usd` (off) | One visitor (IP), per day |
| Daily | `budgets.daily_usd` (20) | Every visitor |
| Monthly | `budgets.monthly_usd` (off) | Every visitor, per calendar month |

```yaml
odiseo_sylius_shopping_assistant:
    budgets:
        session_usd: 0.5
        client_usd: 2
        daily_usd: 20
        monthly_usd: 400
```

The other `budgets` keys are in the [configuration reference](/configuration/reference.md#runtime-sections).

::: info Pro
[Pro](/pro/index.md) sets the caps per channel, [in the admin](/teaching/admin.md#configuration).
:::

::: warning Keep conversations for a month or more
`agent:prune` deletes spend with its conversations. Keep `conversations.retention_days` at 31 or more,
or the monthly cap sums less than was spent.
:::

## When a cap is reached

While the daily or monthly cap is reached the widget isn't rendered (checked once a minute), so the
store can show its own chat instead:

```twig
{% if not odiseo_shopping_assistant_enabled() %}
    {# your fallback chat #}
{% endif %}
```

Someone already chatting sees, in place of the composer, a card with the store's contact. The caps
lift on their own when the day or the month turns. The same card shows when the assistant isn't set
up; an outage or a rate limit is a line in the conversation, with a retry or a wait.

## The contact card

The card's buttons are the links in `contact.links`, by name (`https:`, `mailto:` or `tel:`). Empty,
they're the channel's email and phone number. The first link is the main button, `detail` is a line
under a button, and the icon comes from the link (WhatsApp, email, phone).

```yaml
odiseo_sylius_shopping_assistant:
    contact:
        links:
            whatsapp: { label: 'Chat on WhatsApp', url: 'https://wa.me/5491100000000' }
            email: { label: 'Email us', url: 'mailto:info@shop.test', detail: 'info@shop.test' }
```

A reply may link to these too, without listing their hosts in `widget.link_hosts`. A `%` in a URL is
written `%%`, as anywhere in Symfony's configuration. Style a button by its name with
`.agent-closed__link[data-contact="whatsapp"]`.

The card's title says which cap was reached, from the translations
`odiseo_shopping_assistant.shop.error.limit.session`, `.client`, `.day` and `.month`; under it goes
`odiseo_shopping_assistant.shop.error.closed.text`:

```yaml
# translations/messages.en.yaml
odiseo_shopping_assistant:
    shop:
        error:
            limit:
                session: 'This chat has reached its limit.'
            closed:
                text: 'Write to us and we will answer within the day.'
```

## Rate limits

| Limiter | Limits | Default |
| --- | --- | --- |
| `odiseo_agent_session_start` | New conversations | 10 an hour |
| `odiseo_agent_chat_turn` | Messages | 60 an hour |
| `odiseo_agent_chat_turn_per_session` | Messages in one conversation | 40 an hour |
| `odiseo_shopping_assistant_cart_action` | A card's **Add** button | 120 an hour |

Redefine any of them under `framework.rate_limiter` to change its limits:

```yaml
framework:
    rate_limiter:
        odiseo_agent_chat_turn:
            policy: sliding_window
            interval: '1 hour'
            limit: 100
```

## Cart limits

```yaml
odiseo_sylius_shopping_assistant:
    limits:
        max_quantity_per_item: 24
        max_cart_lines: 100
        max_search_results: 8
```
