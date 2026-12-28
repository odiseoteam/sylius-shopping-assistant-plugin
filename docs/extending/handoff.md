---
description: "Pro: add handoff paths, notices and conditions."
title: Handoff paths and notices
---

# Handoff paths and notices <span class="pro-badge">Pro</span>

Part of [Shopping Assistant Pro](/pro/index.md), the paid add-on of the free plugin.

[Handing off to a person](/features/handoff.md) is built from parts you can add to: a **path** is how the
case goes on for the customer, a **notice** how your team hears of it, and a **condition** decides
which route applies.

All interfaces are under `Odiseo\SyliusShoppingAgentPlugin\Handoff\`.

## Adding a path

A live chat, a callback, a booking link. Implement `HandoffPathInterface` and tag the service with a
name:

```yaml
services:
    App\Handoff\LiveChatPath:
        tags:
            - { name: odiseo_shopping_agent.handoff_path, path: live_chat }
```

- `description()` is one line for the assistant, used when the customer has to choose.
- `contactNeed()` returns `none`, `any`, `email` or `phone`.
- `open()` returns a `HandoffPathResult`: the next step the assistant may tell, and optional buttons
  for the card. Throwing marks the case as failed: the card then shows every contact link and the
  assistant promises nothing.

Then name it in a route's `paths`. A route naming a path that isn't registered fails when the
container is built.

The case reaches the team, and the admin lists it, as soon as the path opens. If nobody has
anything to answer until the customer gets in touch, implement `WaitsForCustomerInterface` too:
the case then reaches the team when the customer opens the card's contact link.

Each path brings its texts as translations, so the widget needs no change:

| Key | Where |
| --- | --- |
| `odiseo_shopping_assistant.shop.card.handoff.heading.<path>` | The card's title |
| `odiseo_shopping_assistant.shop.card.handoff.text.<path>` | The line under the reference |
| `odiseo_shopping_assistant.shop.card.handoff.path.<path>` | The button when the customer chooses |
| `odiseo_shopping_agent.handoff.path.<path>` | The admin's "Next step" column |

The admin's text says whose move it is, not what already happened: "The customer gets in touch",
"The team contacts them".

## Adding a notice

A ticket in your helpdesk, a message in your team's chat. Implement `Notice\HandoffNoticeInterface` and
tag the service `odiseo_shopping_agent.handoff_notice`:

```yaml
services:
    App\Handoff\HelpdeskNotice:
        tags: [odiseo_shopping_agent.handoff_notice]
```

Every tagged notice runs for each case that needs the team, in the worker. Throwing leaves the case
without `notified_at`, and the message is retried.

## Adding a condition

Implement `RouteConditionInterface` and tag the service `odiseo_shopping_agent.handoff_condition` with
a `condition` name. `matches()` gets the value written in the route's `when` and the situation: the
channel, whether the customer is a guest, the known contact and the schedule.

```yaml
services:
    App\Handoff\VipCondition:
        tags:
            - { name: odiseo_shopping_agent.handoff_condition, condition: vip }
```

```yaml
handoff:
    routes:
        - { when: { vip: true }, paths: [team_contact] }
```

## Events

`Event\HandoffEvent` carries the case:

| Event | When |
| --- | --- |
| `odiseo_shopping_agent.handoff.opened` | A case is saved |
| `odiseo_shopping_agent.handoff.updated` | New details join an open case |
| `odiseo_shopping_agent.handoff.path_opened` | A path ran |
| `odiseo_shopping_agent.handoff.reached_team` | The case reached the team, once |
| `odiseo_shopping_agent.handoff.failed` | A path failed |
| `odiseo_shopping_agent.handoff.state_changed` | The team took or resolved it |

```php
use Odiseo\SyliusShoppingAgentPlugin\Handoff\Event\HandoffEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener('odiseo_shopping_agent.handoff.opened')]
final class CrmHandoffListener
{
    public function __invoke(HandoffEvent $event): void
    {
        // Send the case to your CRM.
    }
}
```
