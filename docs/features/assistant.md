---
description: "The tools, the cards, the cart, shipping, orders and memory of the assistant."
---

# What the assistant does

A chat widget in the shop. The customer asks in their own words; the assistant answers with text,
cards and suggestion chips, streamed as they are written.

![The assistant recommending t-shirts in the shop](/images/chat.png){.screenshot}

## Tools

The assistant only knows what its tools return. Each one reads or changes your store through Sylius:

| Capability | Tools | Backed by |
| --- | --- | --- |
| Catalog | `search_products`, `get_product_details` | Your catalog, through Doctrine |
| Cart | `get_cart`, `add_to_cart`, `update_cart_item`, `remove_from_cart`, `checkout` | The Sylius cart of the current session |
| Orders | `get_orders`, `get_order_status` | The signed-in customer's orders |
| Knowledge | `search_knowledge` | Your [policies and guides](/teaching/knowledge.md) |
| Fulfillment | `get_fulfillment_options` | Sylius shipping methods, quoted like the checkout |

Each of these parts can be [replaced](/extending/replacing-parts.md) with your own service.

## Grounded in your data

- **Products**: the assistant can only show, compare or add a product a tool returned in the same
  conversation. It never makes one up.
- **Policies and orders**: it looks them up before it answers. Set the words that call for it in
  your customers' language: see [Grounding](/configuration/reference.md#grounding).
- **Store content can't steer it**: a product description or a page is read as information. A link
  in it is only clickable when it points to your shop or to a
  [host you allow](/configuration/reference.md#widget).

## Cards

| Card | Shows |
| --- | --- |
| Products | A carousel or list, each product with its reason and an **Add** button |
| Comparison | Products side by side, with a recommendation |
| Plan | The steps to reach a goal, such as a project or an outfit |
| Guide | How to choose in a category, from your [buying guides](/teaching/knowledge.md#buying-guides) |
| Checkout | The cart, with a button to the checkout |
| Order status | An order of the signed-in customer, with its shipment |

The chips beside a card offer next steps the card doesn't already cover. To change what fits beside
a card, see [`presentation.chip_notes`](/configuration/reference.md#presentation).

## Cart

The assistant adds, updates and removes lines in the same Sylius cart the shop uses, so the cart
page and the checkout see the change at once. A card's **Add** button goes through the same checks
as the model: stock, the quantity cap per line and the number of lines
(see [`limits`](/configuration/reference.md#limits)).

Every line the assistant puts in is recorded, so the admin can tell which orders it helped with and
how much revenue it assisted ([Conversations](./conversations.md#stages-and-sales)).

## Shipping

`get_fulfillment_options` quotes your shipping methods with their own calculators, for the cart's
address or the postal code the customer gives. Any carrier you have installed quotes too. A method
whose code is in `shipping.pickup_methods` is offered as a pickup; every other one as a delivery.

## Orders

A signed-in customer can ask for their orders and their status. A guest is asked to sign in first.

## Memory across visits

What the customer says they like (sizes, tastes, budget) is kept per guest or customer, and moved
to the account when a guest signs in. Turn it off with `memory.enabled: false`; memory not updated
within `memory.retention_days` (180) is deleted by [`agent:prune`](/operations/console.md).

## What it leaves to your team

The assistant reads orders, it doesn't change them: a cancellation, a refund or a new address is for
the store to do. For those, and when the customer asks for a person, it gives the contact your
[knowledge](/teaching/knowledge.md#how-to-reach-you) says.

::: info Pro
[Pro](/pro/index.md) [hands the case to your team](/features/handoff.md), with a reference and a summary.
:::

## The widget

- A launcher in the corner, with a short [nudge](/extending/widget.md#the-nudge) on product and category
  pages. On a phone it folds to its icon while the reader scrolls down.
- A header button that starts a new conversation (`widget.new_chat_button: false` leaves it out;
  the conversation then lasts as long as the session).
- Your logo at the top of the conversation, from Sylius' shop logo template.
- Themeable with CSS custom properties: see [The widget](/extending/widget.md).
