---
description: "Pro: pass a case to your team with a reference, a summary, a notice and a queue in the admin."
title: Handing off to a person
---

# Handing off to a person <span class="pro-badge">Pro</span>

Part of [Shopping Assistant Pro](/pro/index.md), the paid add-on of the free plugin.

When the assistant can't or shouldn't solve something, it passes the case to your team. The customer
gets a reference and a clear next step, your team gets the case with a summary, and both see the
same reference.

Nothing happens until a route is set. Without one, the assistant has no handoff tool and gives the
contact your [knowledge](/teaching/knowledge.md#how-to-reach-you) says.

## The four parts

| Part | What it answers | Set in |
| --- | --- | --- |
| Topic | Why the case is handed off: a complaint, a request for a person | `handoff.topics` |
| Route | Which paths a topic can take, and when | `handoff.routes` |
| Path | How the case goes on for the customer: they write, or the team contacts them | A tagged service |
| Notice | How the team hears of it: an email, a ticket, a chat message | A tagged service |

A topic picks its route, the route picks a path, and a path can send a notice. They're separate on
purpose: moving from email to a helpdesk changes the notice and keeps the paths, and adding a live
chat adds a path and keeps the notices. Zendesk, Brevo or Slack are notices, not paths: the customer
sees the same thing, only the place where your team reads the case changes.

## Turning it on

```yaml
odiseo_sylius_shopping_assistant:
    handoff:
        hours:
            mon: ['10:00-13:00', '14:00-17:00']
            sat: ['10:00-14:00']
        routes:
            - { paths: [team_contact, customer_writes], choice: priority }
```

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        transports:
            async: 'doctrine://default'   # or the one your store already has
        routing:
            Odiseo\SyliusShoppingAgentPlugin\Handoff\Message\NotifyTeam: async
```

- Route `NotifyTeam` to an async transport and keep a worker running. Without it, the notice is
  sent during the conversation turn.
- The email notice goes to the channel's contact email, or to the addresses in
  `handoff.notice.email.recipients`. With neither, it fails.
- The worker builds the link to the conversation: set `framework.router.default_uri` to the shop's
  URL.

An invalid configuration (an unknown path or condition, a wrong day, a topic without its fields)
fails when the container is built, never during a conversation.

## Topics

The plugin brings four. Change one under the same id, add your own, or turn one off.

| Id | When | Category | Mode |
| --- | --- | --- | --- |
| `person` | The customer asks for a person, even in the middle of another topic | `customer_request` | `direct` |
| `complaint` | A problem with an order already placed, or something only the store can do on it | `needs_action` | `direct` |
| `sensitive` | A lawyer, a consumer protection agency or a legal claim | `out_of_scope` | `direct` |
| `unresolved` | Nothing published answers, the customer is upset, or keeps repeating it | `knowledge_unavailable` | `offer` |

```yaml
handoff:
    topics:
        unresolved: { enabled: false }
        wholesale:
            description: 'A business asks for prices or quantities above what the shop sells.'
            category: sale
            mode: direct
```

- `description` is what the assistant reads to pick the topic. Write it as the situation, not as an
  instruction.
- `category` is for the reports: `customer_request`, `out_of_scope`, `knowledge_unavailable`,
  `tool_unavailable`, `tool_failed`, `system_failed`, `issue_unresolved`, `needs_action`,
  `configured`, `sale` or `other`. A `needs_action` case adds a line to the card saying nothing has
  been changed yet.
- `mode: direct` hands off at once. `mode: offer` offers first, once, and hands off when the
  customer accepts or comes back with the same problem.
- The topics are the same in every channel. A channel turns one off with `channels.<code>.topics.<id>.enabled: false`.
- Label a topic for the admin with the translation `odiseo_shopping_agent.handoff.topic.<id>`.
  Without it, the admin shows the id.

## Routes

A route lists the paths a case can take and when it applies. The first route whose conditions all
hold wins.

```yaml
handoff:
    routes:
        - { when: { customer: guest, hours: closed }, paths: [customer_writes] }
        - { paths: [team_contact, customer_writes], choice: priority }
```

- `when` takes conditions that must all hold: `customer: guest | signed_in`, `hours: open | closed`
  (against `hours`) and `contact: any | email | phone` (that contact is known). Without `when`, the
  route always applies.
- `choice: customer` (the default) shows one button per path and lets the customer pick.
  `choice: priority` takes the first path the known contact allows, with no question.
- `contact` overrides what the paths need: `off` ignores it, `optional` goes on without it. Left
  empty, a path that needs a contact asks for it.
- The most specific routes win: a topic in a channel, then the channel, then the topic, then
  `handoff.routes`.
- `hours` by day (`mon` to `sun`), globally or per channel. Empty counts as always open.

## Paths

| Path | What the customer sees | Needs | Sends a notice |
| --- | --- | --- | --- |
| `customer_writes` | A button to write to the store, with the reference in the message | Nothing | No |
| `team_contact` | That the team will contact them, and when | An email or a phone | Yes |

`customer_writes` uses the first of your [contact links](/operations/spend.md#the-contact-card) and puts
the reference in the message: the WhatsApp text, an email subject. It never carries personal data.
When the case has no contact and `team_contact` is also in the route, the card asks for a phone or an
email, and a contact left later moves the same case to the team.

A `customer_writes` case reaches the team only when the customer opens that link: until then nobody
has anything to answer, so the admin doesn't list it. Opening it twice keeps the first time.

On [WhatsApp](/features/whatsapp.md) the first `https:` link is the message's button; an email or a
phone goes as a line of text.

Need a live chat or a callback? [Add a path](/extending/handoff.md#adding-a-path).

## The email notice

It mails the channel's contact email, or every address in `handoff.notice.email.recipients`, with
the topic, the summary, the order, the contact, the page and a link to the conversation in the
admin. When the customer left an email, it goes as Reply-To.

```yaml
handoff:
    notice:
        email:
            recipients: [info@example.com, support@example.com]
```

It's the Sylius email `odiseo_shopping_agent_handoff_notice`, with the shop's email layout. Override
its template, `@OdiseoSyliusShoppingAgentPlugin/email/handoff_notice.html.twig`, like any Sylius
template. Only a path that needs the team sends a notice, and new details on the same case don't
send a second one.

To send cases to a helpdesk or a chat instead, [add a notice](/extending/handoff.md#adding-a-notice).

## The card

After the case is saved, the assistant shows the handoff card: the reference, the path's texts and
buttons, and what the customer can still do alone. They always match the saved case, so the customer
is never promised a different next step.

The card's texts are translations under `odiseo_shopping_assistant.shop.card.handoff.*`. The promised
time lives in `team_open` and `team_closed`, chosen by your hours; the message that carries the
reference is `odiseo_shopping_assistant.shop.card.handoff.message`.

![The handoff card in the chat](/images/pro-handoff-card.png){.screenshot}

## The case

- The reference is a short random code after `reference_prefix` (`D-` by default), without
  ambiguous characters. It doesn't reveal how many cases there are.
- States: `requested`, `taken`, `resolved` and `failed`.
- New details on the same topic join the open case. A resolved case isn't reopened: the customer
  coming back opens a new one.
- For a signed-in customer, the contact comes from the account or the last order, so the assistant
  doesn't ask for it. When a guest signs in, their open cases move to the account.
- When a channel, customer or conversation is deleted, the case keeps its summary.
- `reachedTeamAt` is when the case reached the team: as soon as its path opens, or when the
  customer opens the contact link on `customer_writes`. A case that failed reaches it too.

## In the admin

- **Handoffs** in the assistant's menu, with the number of pending cases. The grid opens on pending
  and taken cases and filters by state, topic, next step, reference, channel and date.
- Only cases that reached the team show up: in the grid, the menu, the statistics, the conversation
  detail and the [admin API](/features/admin-api.md). The grid's date is when the case reached it.
- The detail shows the conversation beside the case, its contact and whether the team was notified.
  On `customer_writes`, it says when the customer opened the contact link. The header's buttons mark
  it taken or resolved.
- The conversation detail links to its handoffs, and the statistics show the count, the rate and
  the most common topic.
- The grid and the detail are resource routes. `odiseo_shopping_agent_admin_handoff_state`, which
  takes or resolves a case, is a route of its own: with a permission system that checks every admin
  route, give it the resource's update permission.

![A case, with its conversation and summary](/images/pro-handoff.png){.screenshot}

## Testing it

An [eval](/teaching/evals.md) checks that a conversation hands off on the right topic and path:
`"handoff": {"topic": "complaint", "path": "team_contact"}`, under `expected`, asks for a request on
that topic and a card that registered it on that path. Either key can be left out. For a case that
must not hand off, use `"never_calls": ["request_handoff"]`.

## Limits

Opening the card's contact link has a rate limiter of its own,
`odiseo_shopping_agent_handoff_contact`: 30 an hour. Redefine it under `framework.rate_limiter`, like
[the others](/operations/spend.md#rate-limits).

## What is kept

A case is kept with its summary and its contact, also when its conversation is deleted.
[`agent:prune`](/operations/console.md) doesn't delete cases.

## Notices aren't sent

| Check | Why |
| --- | --- |
| A route under `handoff.routes` | Nothing happens without one |
| The channel's contact email, or `handoff.notice.email.recipients` | With neither, the email notice fails |
| A worker consuming the transport `NotifyTeam` is routed to | Otherwise notices wait in the queue |
| `framework.router.default_uri` | The link to the conversation is built in the worker |
