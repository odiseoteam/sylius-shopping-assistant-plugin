```dotenv
# .env
SHOPPING_ASSISTANT_TURN_PLATFORM=anthropic
SHOPPING_ASSISTANT_TURN_MODEL=claude-haiku-5-5
SHOPPING_ASSISTANT_TURN_THINKING_EFFORT=low
SHOPPING_ASSISTANT_MEMORY_PLATFORM=anthropic
SHOPPING_ASSISTANT_MEMORY_MODEL=claude-haiku-5-5
SHOPPING_ASSISTANT_SESSION_BUDGET_USD=0.5
SHOPPING_ASSISTANT_DAILY_BUDGET_USD=20
```

Change `brand_name` and `assistant_name` to your store's: customers read them. The models and the budgets are read from
environment variables, so they can change per environment. Every other option has a default: see the
[configuration reference](/configuration/reference.md).
