```yaml
# config/packages/odiseo_sylius_shopping_assistant.yaml
imports:
    - { resource: "@OdiseoSyliusShoppingAssistantPlugin/config/config.yaml" }

odiseo_sylius_shopping_assistant:
    identity:
        brand_name: 'My Store'
        assistant_name: 'the My Store assistant'
    models:
        turn:
            platform: '%env(SHOPPING_ASSISTANT_TURN_PLATFORM)%'
            model: '%env(SHOPPING_ASSISTANT_TURN_MODEL)%'
            thinking_effort: '%env(SHOPPING_ASSISTANT_TURN_THINKING_EFFORT)%'
        memory:
            platform: '%env(SHOPPING_ASSISTANT_MEMORY_PLATFORM)%'
            model: '%env(SHOPPING_ASSISTANT_MEMORY_MODEL)%'
    budgets:
        session_usd: '%env(float:SHOPPING_ASSISTANT_SESSION_BUDGET_USD)%'
        daily_usd: '%env(float:SHOPPING_ASSISTANT_DAILY_BUDGET_USD)%'
```
