---
description: "Transcripts, statistics, assisted revenue and AI spend in the Sylius admin."
---

# Conversations and statistics

The **Shopping Assistant** section of the admin opens on **Statistics**: conversations, carts,
orders, assisted revenue and AI spend. **Conversations** lists every conversation.

![The assistant's statistics](/images/statistics.png){.screenshot}

## Conversations

The grid shows each conversation's channel, customer, first message, stage and usage. The detail
shows its transcript as the customer saw it: what each side wrote and the cards the assistant
showed, plus the orders it led to.

![A conversation and the order it led to](/images/conversation.png){.screenshot}

A conversation can't be edited, but it can be deleted, one at a time or in bulk. Its messages go
with it, and it leaves the grid and the statistics. The order it led to, the customer's memory and
its spend stay: the spend still counts toward the [caps](/operations/spend.md).

Conversations inactive for longer than `conversations.retention_days` (180 by default) are deleted
by [`agent:prune`](/operations/console.md).

## Stages and sales

The stage follows what the assistant put in the cart, in the chat or with a card's **Add** button, so a
later cart doesn't hide an earlier order:

| Stage | When |
| --- | --- |
| Browsing | No cart, and no line from the assistant |
| In cart | It touched a cart that wasn't placed, or its order was cancelled or refunded |
| Awaiting payment | An order with its lines was placed, and Sylius has it awaiting payment |
| Purchased | An order with its lines was placed, not cancelled, and paid or authorized (also partially, or partially refunded) |

With several orders, the furthest one counts. Paying or cancelling an order moves the stage on its
own.

### Assisted revenue

The revenue of the units the assistant put in the cart, with discounts and without shipping. Units or
products the customer added on their own don't count, and an order counts once, however many
conversations touched it.

The conversation detail lists its orders and the units the assistant added to each.

## Permissions

The conversation grid, detail and delete are Sylius resource routes (`permission: true`). With an
RBAC plugin, their permissions are `odiseo_shopping_assistant.conversation.*`.
