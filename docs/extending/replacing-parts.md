---
description: "Replace the catalog, cart, orders or shipping reader, and add fields to an entity."
---

# Replacing a part

The assistant reads and changes the store through a few interfaces. Each one has a Sylius
implementation; to replace one, alias its interface to your own service.

| Interface | Default |
| --- | --- |
| `Catalog\CatalogReaderInterface` | Doctrine |
| `Cart\CartOperatorInterface` | The Sylius cart of the current session |
| `Order\OrderReaderInterface` | The signed-in customer's orders |
| `Order\TrackingUrlResolverInterface` | The shipment's tracking value, when it's set |
| `Shipping\FulfillmentReaderInterface` | Sylius shipping methods and calculators |
| `Shipping\PostalCodeHintInterface` | The cart's shipping address |
| `Context\ShopperContextInterface` | The Sylius customer and cart |

All under `Odiseo\SyliusShoppingAssistantPlugin\`.

## Example: a carrier's tracking link

```php
namespace App\Shipping;

use Odiseo\SyliusShoppingAssistantPlugin\Order\TrackingUrlResolverInterface;
use Sylius\Component\Core\Model\ShipmentInterface;

final class CarrierTrackingUrlResolver implements TrackingUrlResolverInterface
{
    public function trackingUrl(ShipmentInterface $shipment): ?string
    {
        $code = $shipment->getTracking();

        return null === $code ? null : 'https://track.example-carrier.com/' . rawurlencode($code);
    }
}
```

```yaml
# config/services.yaml
services:
    Odiseo\SyliusShoppingAssistantPlugin\Order\TrackingUrlResolverInterface: '@App\Shipping\CarrierTrackingUrlResolver'
```

An alias your application sets always wins over the plugin's default.

The store's knowledge isn't one of these parts: sources are added, not replaced. See
[Knowledge sources](./knowledge-sources.md).

## Adding fields to an entity

Extend the plugin's entity, set it as the resource model and migrate the difference:

```php
namespace App\Entity\ShoppingAssistant;

use Doctrine\ORM\Mapping as ORM;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversation as BaseAgentConversation;

#[ORM\Entity]
#[ORM\Table(name: 'odiseo_shopping_agent_conversation')]
class AgentConversation extends BaseAgentConversation
{
    #[ORM\Column(nullable: true)]
    private ?string $campaign = null;
}
```

```yaml
odiseo_sylius_shopping_assistant:
    resources:
        conversation:
            classes:
                model: App\Entity\ShoppingAssistant\AgentConversation
```

```bash
bin/console doctrine:migrations:diff
bin/console doctrine:migrations:migrate
```

The resources are `conversation`, `message`, `memory_fact`, `spend_entry` and `order_item`; their
tables are named `odiseo_shopping_agent_*`. The runtime picks the new class up.

[Pro's resources](/configuration/reference.md#resources) are extended the same way.
