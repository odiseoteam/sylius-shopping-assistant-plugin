---
description: "Prompts for Claude Code, Cursor and other coding agents to install the free plugin or Pro, and this documentation as Markdown."
---

# Installing with an AI agent

Claude Code, Cursor, Codex or any coding agent that can read the web and run commands in your project
can install the plugin. Paste the prompt in it, at the root of the store.

## Free

```text
Install the Sylius Shopping Assistant (odiseoteam/sylius-shopping-assistant-plugin) in this Sylius store.

1. Read https://docs.shopping-assistant.odiseo.io/getting-started/requirements.md and tell me if this project misses something.
2. Follow https://docs.shopping-assistant.odiseo.io/getting-started/installation.md in order. Run the check at the end of each step before the next one; if one fails, look in https://docs.shopping-assistant.odiseo.io/operations/troubleshooting.md.
3. Adapt it to how this project runs PHP and Node (Docker, DDEV, local) and to where its assets are. Ask me for the store's name instead of leaving "My Store". Don't edit anything in vendor/.
4. Never ask me for an API key or a password, and don't open .env.local or auth.json. Tell me what to set and where, and wait until I say it's done.
5. Before you migrate the database, tell me which migrations are pending and wait for my OK.
6. When it works, go through "Before going live" in https://docs.shopping-assistant.odiseo.io/getting-started/first-conversation.md with me.
```

## Pro <span class="pro-badge">Pro</span> {#pro}

```text
Install Shopping Assistant Pro (odiseoteam/sylius-shopping-agent-plugin) in this Sylius store. I have a license.

1. Read https://docs.shopping-assistant.odiseo.io/getting-started/requirements.md, with its Pro section, and tell me if this project misses something.
2. Follow https://docs.shopping-assistant.odiseo.io/getting-started/installation-pro.md in order. It covers the free plugin too; if this store already has it, do only what the page says for that case. Run the check at the end of each step before the next one; if one fails, look in https://docs.shopping-assistant.odiseo.io/operations/troubleshooting.md.
3. Adapt it to how this project runs PHP and Node (Docker, DDEV, local) and to where its assets are. Ask me for the store's name instead of leaving "My Store". Don't edit anything in vendor/.
4. Never ask me for the license's credentials, an API key or a password, and don't open .env.local or auth.json. Give me the command or the line to fill in myself, and wait until I say it's done.
5. Before you migrate the database, tell me which migrations are pending and wait for my OK.
6. When it works, go through "Before going live" in https://docs.shopping-assistant.odiseo.io/getting-started/first-conversation.md with me.
```

## What it will ask you for

| | Where you put it |
| --- | --- |
| An API key of [Claude or OpenAI](./model.md) | `.env.local`, or the server's environment |
| The credentials of your license, with Pro | `auth.json`, with the `composer config` command of [step 1](./installation-pro.md#_1-add-odiseo-s-private-repository) |
| Your store's name, policies and contact | It writes them in the [configuration](/configuration/reference.md) and the [knowledge](/teaching/knowledge.md) |

Type the keys and the credentials yourself, outside the chat.

## This documentation, for an agent

- Every page is also Markdown: add `.md` to its address, or use the button under its title.
- [`/llms.txt`](https://docs.shopping-assistant.odiseo.io/llms.txt) lists every page, and
  [`/llms-full.txt`](https://docs.shopping-assistant.odiseo.io/llms-full.txt) has them all in one file.

It's also good at [teaching the assistant](/teaching/index.md): give it your policies and ask for the
[knowledge files](/teaching/knowledge.md), or a conversation that went wrong and ask for the
[eval case](/teaching/evals.md).
