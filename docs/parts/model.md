This is Claude's; for OpenAI, or a mix, see [Connecting the model](/getting-started/model.md). Flex may
have created the file: add `cache_retention` to it.

```yaml
# config/packages/ai.yaml
ai:
    platform:
        anthropic:
            api_key: '%env(ANTHROPIC_API_KEY)%'
            cache_retention: none
```

Set the key in `.env.local`, which isn't committed, or in the server's environment. Flex also adds an
empty `ANTHROPIC_API_KEY=` to `.env`: leave it empty, that file is committed.

```dotenv
# .env.local
ANTHROPIC_API_KEY=your-key
```
