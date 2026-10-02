<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Showcase;

use Odiseo\AiConversationalAgentBundle\Capability\CapabilityRegistry;
use Odiseo\AiConversationalAgentBundle\Capability\Limits;
use Odiseo\AiConversationalAgentBundle\Capability\ToolContext;
use Odiseo\AiConversationalAgentBundle\Fencing\Fence;
use Odiseo\AiConversationalAgentBundle\Presentation\PresentationRunner;
use Odiseo\AiConversationalAgentBundle\Session\SeenRecord;
use Odiseo\AiConversationalAgentBundle\Session\SessionContext;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\AiConversationalAgentBundle\Streaming\EventType;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Cart\CartOperatorInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Catalog\CatalogReaderInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Session\ShopProvenance;

/**
 * Builds the showcase cards the way a real turn does: fixture products are read from the
 * catalog into provenance, and each component is validated and enriched. What no tool returns
 * (checkout, which reads the viewer's cart) comes ready in the fixture. Each store provides its
 * own fixture; without one there is no showcase.
 */
final class ShowcaseBuilder
{
    public function __construct(
        private readonly CapabilityRegistry $capabilities,
        private readonly CatalogReaderInterface $catalog,
        private readonly CartOperatorInterface $cart,
        private readonly Fence $fence,
        private readonly Limits $limits,
        private readonly ?string $timezone,
        private readonly string $fixturePath,
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== $this->fixturePath && is_file($this->fixturePath);
    }

    /** @return array{cards: list<array{label: string, component: string, payload: array<string, mixed>}>, suggestions: list<string>} */
    public function build(): array
    {
        /** @var array{products: list<string>, orders: list<array<string, mixed>>, cards: list<array<string, mixed>>, suggestions: list<string>} $fixture */
        $fixture = json_decode((string) file_get_contents($this->fixturePath), true, 512, \JSON_THROW_ON_ERROR);

        $state = new TurnState();
        $this->seed($state, $fixture['products'], $fixture['orders']);
        $session = new SessionContext('showcase', 'guest-showcase', $this->timezone ?? date_default_timezone_get());
        $tools = new ToolContext($session, $state, $this->fence, $this->limits);
        $components = $this->capabilities->components();

        $cards = [];
        foreach ($fixture['cards'] as $card) {
            $label = Scalar::string($card['label'] ?? null);
            if (isset($card['payload'])) {
                /** @var array<string, mixed> $payload */
                $payload = $card['payload'];
                if ('checkout' === $card['component']) {
                    $cart = Scalar::keyed($payload['cart'] ?? null);
                    $cart['items'] = array_map($this->withThumbnail(...), Scalar::rows($cart['items'] ?? null));
                    $payload['cart'] = $cart;
                    $payload['checkout_url'] = $this->cart->checkoutUrl();
                }
                $cards[] = ['label' => $label, 'component' => Scalar::string($card['component'] ?? null), 'payload' => $payload];

                continue;
            }

            $tool = Scalar::string($card['tool'] ?? null);
            $component = $components[$tool] ?? throw new \RuntimeException(\sprintf('%s is not a presentation tool', $tool));
            /** @var array<string, mixed> $input */
            $input = $card['input'];
            $outcome = PresentationRunner::run($component, $input, $tools, '');
            $ui = null;
            foreach ($outcome->events as $event) {
                if (EventType::Ui === $event->type) {
                    $ui = $event;
                }
            }
            if (null === $ui) {
                throw new \RuntimeException(\sprintf('%s produced no card: %s', $tool, $outcome->resultText));
            }

            /** @var array{component: string, payload: array<string, mixed>} $data */
            $data = $ui->data;
            $cards[] = ['label' => $label, 'component' => $data['component'], 'payload' => $data['payload']];
        }

        return ['cards' => $cards, 'suggestions' => $fixture['suggestions']];
    }

    /**
     * Fixture cart lines have no image; take the catalog product's.
     *
     * @param array<string, mixed> $line
     *
     * @return array<string, mixed>
     */
    private function withThumbnail(array $line): array
    {
        if (isset($line['image_url'])) {
            return $line;
        }
        $details = $this->catalog->details(Scalar::string($line['product_id'] ?? null));

        return null === $details?->product->imageUrl ? $line : $line + ['image_url' => $details->product->imageUrl];
    }

    /**
     * @param list<string>               $productIds
     * @param list<array<string, mixed>> $orders
     */
    private function seed(TurnState $state, array $productIds, array $orders): void
    {
        foreach ($productIds as $productId) {
            $details = $this->catalog->details($productId)
                ?? throw new \RuntimeException(\sprintf('product %s is not in the catalog; update the fixture', $productId));
            ShopProvenance::remember($state, $details->product, ...$details->variants);
        }
        foreach ($orders as $order) {
            $state->remember(new SeenRecord(Scalar::string($order['order_id'] ?? null), ShopProvenance::KIND_ORDER, $order));
        }
    }
}
