```yaml
# config/routes/odiseo_sylius_shopping_assistant.yaml
odiseo_shopping_assistant:
    resource: "@OdiseoSyliusShoppingAssistantPlugin/config/routes/shop.yaml"

odiseo_shopping_assistant_admin:
    resource: "@OdiseoSyliusShoppingAssistantPlugin/config/routes/admin.yaml"
    prefix: '/%sylius_admin.path_name%'

when@dev:
    odiseo_shopping_assistant_showcase:
        resource: "@OdiseoSyliusShoppingAssistantPlugin/config/routes/showcase.yaml"
```
