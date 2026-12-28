---
description: "Open the assistant to a few people with a link before everyone."
---

# Restricted launch

Open the assistant to a few people before everyone: with `access.restricted: true`, only a session
that came in with `?agent=<token>` sees it.

```yaml
when@prod:
    odiseo_sylius_shopping_assistant:
        access:
            restricted: true
            token: '%env(SHOPPING_ASSISTANT_ACCESS_TOKEN)%'
            # query_parameter: agent
```

Then share a link such as `https://shop.example.com/?agent=<token>`.

- The page reloads without the token, and the session keeps access while it lasts.
- Every other session gets a 404 from the agent's routes and no widget.
- A new token closes the sessions the old one opened.
- An empty token keeps the assistant closed to everyone.
- A response to a session with access is `Cache-Control: private, no-store`; every other one keeps
  its headers, so a page cache goes on serving the shop without the assistant.

`restricted: false` opens it to everyone. With [Pro](/teaching/admin.md#general), a single channel can be
turned off in the admin.
