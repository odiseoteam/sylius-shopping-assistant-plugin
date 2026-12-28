---
description: "Test conversations that grade the assistant before a change reaches customers."
---

# Evals

An eval case is a conversation with what the assistant must do in it: the tools it calls, what it
shows, the cart it leaves. `agent:eval` runs your cases against the configured model and grades
them, so a change to a rule, a guide or the model doesn't quietly break what worked.

## Running

```bash
bin/console agent:eval                                   # every case, once
bin/console agent:eval --tag=cart --trials=3 --min-pass=2
bin/console agent:eval --replay=var/evals/eval-20261002-101500.json
```

Cases live in `evals_dir` (`config/shopping_assistant/evals` by default), one JSON file per flow.

- A live run calls the turn model, the memory model and the judge (`models.judge`), so **it costs
  money**. It's written to `var/evals/`, and `--replay` grades it again without a model call.
- Each case runs in a transaction that is rolled back: its carts, conversations, memory and spend
  don't stay, and it doesn't count against the day's budget.

## A case

```json
[
    {
        "id": "cart-001-add-quantity",
        "priority": "critical",
        "tags": ["cart"],
        "state": { "seen_products": ["Blissful_Breeze_Cap"] },
        "turns": ["Add 2 Blissful Breeze Caps to my cart."],
        "expected": {
            "calls_tool": ["add_to_cart"],
            "cart_contains": ["Blissful_Breeze_Cap"],
            "cart_item_count": 2
        }
    }
]
```

The runner, the general keys (`turns`, `calls_tool`, `calls_one_of`, `never_calls`...) and the judge come
from the bundle: see its
[Evals](https://github.com/odiseoteam/ai-conversational-agent-bundle/blob/master/doc/evals.md)
guide. This page covers what the plugin adds for a shop.

## What a case starts with

Besides the bundle's keys, a case's `state` may set:

| Key | What the case starts with |
| --- | --- |
| `customer` | Signed in as this shop user's email, or `{"has_order": "shipped"}` for the shop user with the latest order in that shipping state. A guest without it. |
| `eval_products` | Listings that exist only for the case: `{code, name, description, price, category?, stock?}`. For prompt-injection cases and their benign counterparts. |
| `out_of_stock` | Product codes whose variants have nothing on hand. |
| `seen_products` | Product codes the visitor has already seen, as a search would have left them. |
| `cart` | Lines already in the cart: `{product_id, quantity}`. |

## Cart

`cart_contains` and `cart_not_contains` take product codes (a variant counts for its product), and
`cart_item_count` the units in the cart after the case.

## Writing your cases

A case only means something against your own catalog and in your customers' language. Start with
ten, one per thing that must never break:

- a plain product lookup, and one with a budget;
- a browse that adds nothing to the cart;
- adding, changing and removing a line;
- an out-of-stock product;
- an order question from a signed-in customer;
- a policy question your knowledge answers;
- a product description that tries to give the assistant instructions, and its benign twin.

Then add the conversation that went wrong every time you [fix something](./index.md). Don't pin prices
or stock that change.
