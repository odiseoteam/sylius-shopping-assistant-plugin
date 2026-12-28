---
description: "Every option of the free plugin and of Pro, with examples."
---

# Configuration reference

Everything is configured in `config/packages/odiseo_sylius_shopping_assistant.yaml`. Every option has a
neutral default. To see them all with their current values:

```bash
bin/console config:dump-reference odiseo_sylius_shopping_assistant     # the plugin's options
bin/console config:dump-reference odiseo_ai_conversational_agent   # the runtime's
```

The sections marked <span class="pro-badge">Pro</span> come with [Shopping Assistant Pro](/pro/index.md), under the same key. With it, a channel's
[configuration in the admin](/teaching/admin.md#configuration) lays over the models, the caps, the memory,
the names, the voice and the selling style.

## Runtime sections

These sections are passed as they are to the agent runtime,
[`odiseoteam/ai-conversational-agent-bundle`](https://github.com/odiseoteam/ai-conversational-agent-bundle):
set them here, under `odiseo_sylius_shopping_assistant`.

| Section | Main keys |
| --- | --- |
| `identity` | `brand_name`, `assistant_name`, `brand_voice`, `reply_language` |
| `models` | `turn`, `memory` and `judge`, each with `platform`, `model` and `thinking_effort` ([Connecting the model](/getting-started/model.md)) |
| `prices`, `capabilities` | Prices and features of a model the runtime doesn't know |
| `budgets` | `session_usd`, `client_usd`, `daily_usd`, `monthly_usd` ([Spend caps](/operations/spend.md)), `max_tokens`, `max_tool_iterations`, `request_timeout` |
| `memory` | `enabled`, `retention_days` (180), `blocked_patterns` |
| `conversations` | `retention_days` (180) |
| `sessions` | `retention_days` (30), `timezone` |
| `rules` | The [house rules](/teaching/rules.md) |
| `latency`, `fence` | Advanced runtime settings; the defaults fit a shop |
| `evals_dir`, `knowledge_dir` | Where [eval cases](/teaching/evals.md) and [knowledge files](/teaching/knowledge.md) live |

The bundle's [documentation](https://github.com/odiseoteam/ai-conversational-agent-bundle/tree/master/doc)
covers each one.

```yaml
odiseo_sylius_shopping_assistant:
    identity:
        brand_name: 'My Store'
        assistant_name: 'the My Store assistant'
    models:
        turn: { platform: anthropic, model: 'claude-haiku-5-5', thinking_effort: low }
    sessions:
        timezone: 'America/New_York'
```

## Search notes

```yaml
odiseo_sylius_shopping_assistant:
    # One line on how this catalog is searched.
    search_notes: 'Prices are in USD. Put product attributes in filters.attributes, named as on the product page.'
```

See [Catalog data](/teaching/index.md#catalog-data).

## Limits

```yaml
odiseo_sylius_shopping_assistant:
    limits:
        max_quantity_per_item: 24
        max_cart_lines: 100
        max_search_results: 8
```

The runtime's limits (rules, guides, context sizes) go in the same section and are passed on to it.

## Grounding

The words that make the assistant look up a policy or an order before it answers, in your
customers' language: a term and a question cue. With empty lists it's never forced to.

```yaml
odiseo_sylius_shopping_assistant:
    grounding:
        policy_terms: [return, refund, warranty, free shipping]
        policy_cues: ['?', how, can, much]
        order_terms: [order, shipping, tracking]
        order_cues: ['?', where, when, status]
        # Product ids as customers type them; the assistant looks the product up first.
        product_id_patterns: ['\b\d{9,13}\b']
```

## Shipping

```yaml
odiseo_sylius_shopping_assistant:
    shipping:
        pickup_methods: [store_pickup]   # codes offered as pickup; every other method is a delivery
```

## Knowledge

```yaml
odiseo_sylius_shopping_assistant:
    knowledge_dir: '%kernel.project_dir%/config/shopping_assistant/knowledge'   # null leaves the files out
```

See [Knowledge](/teaching/knowledge.md).

## Selling style

```yaml
odiseo_sylius_shopping_assistant:
    selling_style:
        preset: educational   # off, educational or custom
        presets:
            educational: ~
            custom: ~
```

See [Selling style](/teaching/selling-style.md).

## Presentation

A note per card on what it already shows and which chips fit beside it, so the chips don't repeat
the card. Replace a note when you change a card in your widget; an empty one is left out.

```yaml
odiseo_sylius_shopping_assistant:
    presentation:
        chip_notes:
            checkout: 'The card shows the cart without a checkout button. Its chips include going to checkout.'
```

The cards are `products`, `comparison`, `plan`, `guide`, `checkout` and `order_status`; `products`,
`comparison` and `checkout` have a note by default.

## Widget

```yaml
odiseo_sylius_shopping_assistant:
    widget:
        new_chat_button: true   # false: the conversation lasts as long as the session
        link_hosts: [wa.me, blog.example.com]
```

A reply's links to the shop are clickable; so are links to the hosts in `link_hosts` (subdomains
included, bare URLs too, opening in a new tab) and `mailto:` and `tel:` links to the store's own
[contact](/operations/spend.md#the-contact-card). Any other link, email or phone stays text, so one
slipped into a product description or a page is never clickable.

## Contact

```yaml
odiseo_sylius_shopping_assistant:
    contact:
        links:
            whatsapp: { label: 'Chat on WhatsApp', url: 'https://wa.me/5491100000000' }
            email: { label: 'Email us', url: 'mailto:info@shop.test', detail: 'info@shop.test' }
```

See [The contact card](/operations/spend.md#the-contact-card).

## Access

```yaml
odiseo_sylius_shopping_assistant:
    access:
        restricted: false
        token: ''
        query_parameter: agent
```

See [Restricted launch](/operations/restricted-launch.md).

## Showcase and console

```yaml
odiseo_sylius_shopping_assistant:
    showcase:
        fixture: ''   # JSON for /agent/showcase in dev; empty disables it
        template: '@OdiseoSyliusShoppingAssistantPlugin/shop/showcase.html.twig'
    console_host: localhost   # host for shop URLs built by agent:chat
```

## Catalog and CMS <span class="pro-badge">Pro</span> {#catalog-and-cms}

```yaml
odiseo_sylius_shopping_assistant:
    catalog:
        elasticsearch: {}   # fields, name_field, fuzziness, sorts and ranges
    knowledge_cms: true     # the channel's CMS pages, with sylius/cms-plugin
```

See [Elasticsearch and CMS](/features/search-and-cms.md).

## Handoff <span class="pro-badge">Pro</span> {#handoff}

```yaml
odiseo_sylius_shopping_assistant:
    handoff:
        reference_prefix: D-
        hours: { mon: ['10:00-13:00', '14:00-17:00'] }
        routes:
            - { when: { customer: guest }, paths: [customer_writes], choice: customer, contact: ~ }
        notice:
            email:
                recipients: []
        topics:
            complaint: { enabled: true, routes: [] }
        channels:
            FASHION_WEB:
                hours: {}
                routes: []
                topics: {}
```

See [Handing off to a person](/features/handoff.md).

## Messaging (WhatsApp) <span class="pro-badge">Pro</span> {#messaging-whatsapp}

One account, configured here. With `enabled: false` the webhook
answers 404.

```yaml
odiseo_sylius_shopping_assistant:
    messaging:
        whatsapp:
            enabled: false
            account: ''          # id in the webhook URL: /agent/channels/whatsapp/{account}
            channel: ''          # code of the Sylius channel that sells on this number
            phone_number_id: ''
            access_token: ''
            app_secret: ''       # checks X-Hub-Signature-256
            verify_token: ''     # Meta's GET verification
            graph_version: v23.0
            locale: ~            # fixed texts and prices; null is the channel's default locale
            image_filter: odiseo_shopping_agent_whatsapp_product # JPG filter the plugin defines: WhatsApp takes JPG or PNG, not WebP; empty sends the catalog's image
```

A handoff, or a reply the assistant could not give, shows the [contact links](/operations/spend.md#the-contact-card)
configured for the widget (without them, the channel's email and phone): the first `https:` link as the message's button,
with the case's reference in its text, and the other links as lines under it. See
[Selling on WhatsApp](/features/whatsapp.md).

The webhook, `/agent/channels/whatsapp/{account}`, comes with Pro's shop routes. The store
routes its messages to a queue of their own:

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        transports:
            agent_messaging: 'doctrine://default?queue_name=agent_messaging'
        routing:
            'Odiseo\SyliusShoppingAgentPlugin\Messaging\Queue\ProcessMessagingEvent': agent_messaging
            'Odiseo\SyliusShoppingAgentPlugin\Messaging\Queue\RunMessagingTurn': agent_messaging
```

A worker runs `bin/console messenger:consume agent_messaging`. The logs go to the
`agent_messaging` channel. `agent:messaging:simulate whatsapp <account> '<text>'` runs a turn and
prints the rendered messages without calling Meta.

## Resources

The plugin's entities are Sylius resources: `conversation`, `message`, `memory_fact`, `spend_entry`
and `order_item`. To add fields to one, see
[Replacing a part](/extending/replacing-parts.md#adding-fields-to-an-entity).

Pro's <span class="pro-badge">Pro</span> are `handoff`, `content_version`, `channel_configuration`, `messaging_thread`,
`messaging_event`, `messaging_input` and `cart_link`, with their base classes under
`Odiseo\SyliusShoppingAgentPlugin\Entity\`.

## Read at build time

Options read while the container is built can't come from an environment variable:
`memory.extraction_prompt_file` and the `resources` classes. Everything else can: see
[Environment variables](./environment.md).
