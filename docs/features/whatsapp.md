---
description: "Pro: the same assistant selling on a WhatsApp Business number."
title: Selling on WhatsApp
---

# Selling on WhatsApp <span class="pro-badge">Pro</span>

Part of [Shopping Assistant Pro](/pro/index.md), the paid add-on of the free plugin.

The same assistant answers on a WhatsApp Business number: it searches the catalog, shows products,
fills a cart and sends a link to pay on the shop. It uses the shop's catalog, prices, stock and
rules, so it says on WhatsApp what it says in the widget.

## What the customer sees

| In the widget | On WhatsApp |
| --- | --- |
| Product cards | A carousel: photo, price, **See this** and **Add**; one product is a photo with its details |
| Chips | Up to three reply buttons; more, or longer than a button's title, a list to choose from |
| The cart and checkout | The total and a **Go to checkout** button that opens the shop with that cart |
| The handoff card | The reference and the [contact links](/operations/spend.md#the-contact-card), the first `https:` one as a button |

Some things work differently:

- **Text only.** A voice note, a photo or a sticker gets a fixed reply that asks to write it.
- **Messages close together are one turn.** The assistant waits 2 seconds after the last one, 10 at
  most, and answers them together.
- **A new conversation after a day of silence.** The next message starts it.
- **It only answers.** It never writes first, so every reply falls within Meta's 24-hour service
  window and no template is needed.
- **The checkout link lasts 6 hours.** It opens the chat's cart in any browser; once expired, the
  shop says to ask for a new one.

## Before you start

| You need | Why |
| --- | --- |
| A Meta app with the WhatsApp product, and a number | Meta's test number works to try it, with up to 5 allowed recipients |
| The shop on a public HTTPS host | Meta calls the webhook, and downloads the photos from the shop |
| A hostname on the Sylius channel | The checkout link and the photos are built on it |
| A worker for the `agent_messaging` queue | The webhook only records the message: the answer runs in the queue |
| LiipImagine | Product photos go as JPG; WhatsApp doesn't take WebP |

## Setting it up

### 1. In Meta

1. Create an app of type **Business** and add the **WhatsApp** product.
2. In **API Setup**, note the **Phone number ID** and create an access token. The temporary one lasts
   24 hours; for a real number, use a system user's token.
3. In **App settings → Basic**, note the **App secret**.
4. Pick a **verify token**: any string, the same in Meta and in your configuration.

### 2. In the store

```yaml
# config/packages/odiseo_sylius_shopping_agent.yaml
odiseo_sylius_shopping_assistant:
    messaging:
        whatsapp:
            enabled: true
            account: main          # goes in the webhook URL
            channel: WEB           # the Sylius channel that sells on this number
            phone_number_id: '%env(WHATSAPP_PHONE_NUMBER_ID)%'
            access_token: '%env(WHATSAPP_ACCESS_TOKEN)%'
            app_secret: '%env(WHATSAPP_APP_SECRET)%'
            verify_token: '%env(WHATSAPP_VERIFY_TOKEN)%'
```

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

Keep a worker running, as you do for the shop's other queues:

```bash
bin/console messenger:consume agent_messaging
```

Every option is in the [configuration reference](/configuration/reference.md#messaging-whatsapp).

### 3. Connecting the webhook

1. In Meta, **WhatsApp → Configuration → Webhook**: the callback URL is
   `https://<your shop>/agent/channels/whatsapp/<account>`, and the verify token the one you
   configured. Meta checks it when you save.
2. Subscribe to the **messages** field.
3. With the test number, add your phone under **API Setup → To → Manage phone number list**.

Write to the number. If nothing comes back, see
[It doesn't answer](#it-doesn-t-answer).

## Trying it without Meta

`agent:messaging:simulate` runs a turn as if a message had arrived, and prints what would be sent.
`--from` picks the customer, and `--reply-id` simulates a tap on a button:

```bash
bin/console agent:messaging:simulate whatsapp main 'I want a t-shirt'
```

## Developing locally

Meta needs to reach the shop: open a tunnel (`cloudflared`, `ngrok`) to your local shop, use its
URL for the webhook, and set it as the hostname of the channel that sells on the number. Without
that, the checkout link and the photos point to a host Meta and the customer can't open.

## Photos

The plugin defines the `odiseo_shopping_agent_whatsapp_product` filter (JPG, 1200 px) and serves
the photos on a signed route, `/agent/media/...`, so only a URL the plugin built opens. To use
another filter, set `image_filter`; empty sends the catalog's image as it is, which WhatsApp only
takes if it is JPG or PNG.

## Texts and language

The assistant answers in the customer's language. The fixed texts (buttons, the reference, the
failure message) are in the account's `locale`, or the channel's default locale. Change them in
your translations, under `odiseo_shopping_agent.messaging`.

## Logs

WhatsApp logs to the `agent_messaging` channel: a failed turn, a message Meta didn't deliver, a
delivery report that didn't come. Add it to the handler in [Logging](/operations/logging.md).

## Privacy

Meta processes the messages too: name it in your privacy policy along with the model provider. The
store keeps, and [`agent:prune`](/operations/console.md) doesn't delete:

| Data | What it holds |
| --- | --- |
| Threads | The customer's WhatsApp id, phone and profile name, one row per customer |
| Events | Each message and delivery report as Meta sent it, text included |

## It doesn't answer

| Check | Why |
| --- | --- |
| A worker consuming `agent_messaging` | The webhook only records the message; the answer runs in the queue |
| The webhook in Meta, subscribed to **messages** | Without the field, Meta sends nothing |
| `app_secret` | With a wrong one, every message is refused with a 401 |
| The `agent_messaging` log | A failed turn or a message Meta refused is there, with Meta's error |

| Meta's error | Meaning |
| --- | --- |
| 131030 | The number isn't in the test number's allowed list. Add it in **API Setup** |
| 131053 | Meta couldn't read the photo: check `image_filter` gives JPG or PNG |
| 131047 | More than 24 hours since the customer's last message: the window closed |

## Links or photos don't open

They're built on the hostname of the Sylius channel that sells on the number. Set it to the shop's
public host; locally, to the tunnel's ([Developing locally](#developing-locally)).
