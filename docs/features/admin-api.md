---
description: "Endpoints for conversations and, with Pro, handoffs, rules and knowledge documents."
---

# Admin API

Endpoints on Sylius' admin API to read the conversations and their messages. [Pro](/pro/index.md) adds the
handoffs, and reads and publishes the rules and the knowledge. They're registered only when the store runs `sylius/api-bundle` with API Platform; without it the plugin works the same.

## Authentication

Under Sylius' API prefix (`/api/v2` by default) and its `api_admin` firewall: a JWT from
`POST /api/v2/admin/administrators/token`, for an administrator with `ROLE_API_ACCESS`.

```bash
curl -H "Authorization: Bearer $TOKEN" https://shop.example.com/api/v2/admin/shopping-assistant/conversations
```

## Endpoints

| Endpoint | Returns |
| --- | --- |
| `GET /admin/shopping-assistant/conversations` | Conversations, newest activity first |
| `GET /admin/shopping-assistant/conversations/{id}` | One conversation |
| `GET /admin/shopping-assistant/conversations/{id}/messages` | Its transcript, in order |

With [Pro](/pro/index.md), also:

| Endpoint <span class="pro-badge">Pro</span> | Returns |
| --- | --- |
| `GET /admin/shopping-assistant/handoffs` | Handoffs that reached the team, latest first |
| `GET /admin/shopping-assistant/handoffs/{id}` | One handoff, with its contact details |
| `GET /admin/shopping-assistant/rules` | The house rules, with their drafts |
| `GET /admin/shopping-assistant/rules/{code}` | One rule |
| `POST /admin/shopping-assistant/rules` | Creates and publishes a rule |
| `PUT /admin/shopping-assistant/rules/{code}` | Publishes a new version of a rule |
| `PATCH /admin/shopping-assistant/rules/{code}` | The same, sending only the fields that change |
| `GET /admin/shopping-assistant/rules/{code}/versions` | Its published versions, newest first, without their data |
| `GET /admin/shopping-assistant/rules/{code}/versions/{number}` | One version, with its data |
| `GET /admin/shopping-assistant/knowledge-documents` … | The same seven for the knowledge documents |

### Conversations

A conversation shows its channel and customer as IRIs, its dates, its
[`stage`](./conversations.md#stages-and-sales), the `orderNumber` of its order (`null` while the order is
still a cart) and, in `orderNumbers`, every order it led to. The session id and the runtime state are
never serialized.

### Messages

The transcript the admin shows: what each side wrote, and the cards and cart changes the assistant
made, in `tools`. Searches, reads and tool results are left out, and so is the raw payload. Each tool
has its `name`, the plan's `title`, the `products` it named (`code`, `note`, `quantity`), the plan's
`steps` and the `order` of an order status card. The transcript isn't paginated.

### Rules and knowledge documents <span class="pro-badge">Pro</span>

The same items the admin's Rules and Knowledge screens edit, through the same code: the API checks
what the forms check and publishes under the same caps (rules on, characters per rule, guides on,
characters in a guide's `when`). A request the caps refuse answers `422` with the screen's message
in `violations`. The author of each version is the administrator the token belongs to.

- **Knowledge documents** are the plugin's own: the Markdown files and the ones written in the
  admin. Other sources, such as the CMS pages, are edited where they live and aren't listed.
- **Reading** gives every item, the configured ones and the ones written in the admin. `origin` is
  `file` (the configuration), `file_edited` (a version published over it) or `admin`; `version` is
  the version in use, 0 for an item that only has a draft, and `draft` holds unpublished changes.
- **Writing publishes at once**, there's no draft step. `POST` takes the `code` (lowercase letters,
  numbers and dashes; it can't change later) and every field; `PUT` replaces every field of the
  version in use, also over a configured item, and drops the item's draft. `PATCH` does the same
  with only the fields it sends (`Content-Type: application/merge-patch+json`): the rest keep the
  value of the version in use, and the result is checked like a `PUT`. A document keeps its `url`.
  `note` is optional and shows in the history.
- **Versions** list newest first and end with the configuration as version 1 when the item has
  one. `fromConfiguration` marks it, and a later version that went back to it; `current` marks the
  one in use. The list leaves each version's `data` out, since a long document's history adds up
  fast; read one version to get it. There's no restore endpoint: read the version and `PUT` its
  data.

```bash
curl -X PATCH -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/merge-patch+json" \
  -d '{"enabled": false, "note": "Off during the sale"}' \
  https://shop.example.com/api/v2/admin/shopping-assistant/rules/no-discount-codes

curl -X PUT -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"title": "No discount codes", "category": "sales", "text": "Never mention discount codes.", "enabled": true, "note": "Stricter"}' \
  https://shop.example.com/api/v2/admin/shopping-assistant/rules/no-discount-codes
```

Rule `category` is one of `style`, `sales`, `clarification`, `other`; document `kind` is one of
`policy`, `guide`, `snippet`. 

The OpenAPI document (`/api/v2/docs`) lists every field.

## Filters

Conversations take `channel.code`, `customer.email`, `createdAt[after]` and `[before]`,
`updatedAt[after]` and `[before]`, `order[createdAt]` and `order[updatedAt]`.

Handoffs <span class="pro-badge">Pro</span> take `reference`, `state`, `category`, `topic`, `path`, `channel.code`,
`customer.email`, `createdAt[...]`, `reachedTeamAt[...]`, `order[createdAt]`, `order[updatedAt]` and
`order[reachedTeamAt]`.

## Removing an endpoint

Each operation is named `sylius_api_admin_odiseo_shopping_assistant_*`, and Pro's
`sylius_api_admin_odiseo_shopping_agent_*`. Remove one with Sylius' own option:

```yaml
sylius_api:
    operations_to_remove:
        - sylius_api_admin_odiseo_shopping_assistant_conversation_get
```

## Permissions

The endpoints ask for the same permissions as the admin screens:
`odiseo_shopping_assistant.conversation.index` and `.show`. Messages have no screen of their own: an
RBAC plugin maps them to the conversation. With `odiseoteam/sylius-rbac-plugin`:

```yaml
odiseo_sylius_rbac:
    folded_api_subjects:
        odiseo_shopping_assistant.message: odiseo_shopping_assistant.conversation
```

### Handoffs, rules and documents <span class="pro-badge">Pro</span>

The handoff endpoints ask for the same permissions as their admin screens:
`odiseo_shopping_agent.handoff.index` and `.show`.

Rules and documents aren't Sylius resources, so a permission system can't derive theirs from the
operation: declare them by operation name, which is also the route name. With
`odiseoteam/sylius-rbac-plugin`, which refuses an admin API operation without a permission, give
them the screens' permissions (reading needs `view`; `POST`, `PUT` and `PATCH` need `update`):

```yaml
odiseo_sylius_rbac:
    route_permissions:
        sylius_api_admin_odiseo_shopping_agent_rule_get_collection: { permission: odiseo_shopping_agent.rule.view }
        sylius_api_admin_odiseo_shopping_agent_rule_get: { permission: odiseo_shopping_agent.rule.view }
        sylius_api_admin_odiseo_shopping_agent_rule_version_get_collection: { permission: odiseo_shopping_agent.rule.view }
        sylius_api_admin_odiseo_shopping_agent_rule_version_get: { permission: odiseo_shopping_agent.rule.view }
        sylius_api_admin_odiseo_shopping_agent_rule_post: { permission: odiseo_shopping_agent.rule.update }
        sylius_api_admin_odiseo_shopping_agent_rule_put: { permission: odiseo_shopping_agent.rule.update }
        sylius_api_admin_odiseo_shopping_agent_rule_patch: { permission: odiseo_shopping_agent.rule.update }
        # The same seven as document_*, with odiseo_shopping_agent.document.view and .update.
```

Without a permission system, any administrator with `ROLE_API_ACCESS` can publish rules and
documents through the API.
