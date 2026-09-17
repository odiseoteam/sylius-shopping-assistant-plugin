<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability;

use Odiseo\AiAgentBundle\Gate\ProvenanceGate;
use Odiseo\AiAgentBundle\Presentation\EnrichmentContext;
use Odiseo\AiAgentBundle\Presentation\PresentationRefused;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Product;

/**
 * Por donde pasa cada payload de una card: el modelo elige y anota, y los datos de la card se
 * unen acá desde lo que la sesión realmente leyó. Un id que la sesión no vio se descarta y se
 * le dice al modelo cuál, así un precio o un título inventado nunca llega al cliente.
 */
final class PayloadGuard
{
    public static function text(mixed $value, int $maxChars, string $field): string
    {
        $text = \is_scalar($value) ? trim((string) $value) : '';
        if ('' === $text) {
            throw new \InvalidArgumentException(\sprintf('%s is required.', $field));
        }

        return mb_substr($text, 0, $maxChars);
    }

    public static function optionalText(mixed $value, int $maxChars): ?string
    {
        $text = \is_scalar($value) ? trim((string) $value) : '';

        return '' === $text ? null : mb_substr($text, 0, $maxChars);
    }

    /** @return list<string> */
    public static function textList(mixed $value, int $max, int $maxChars): array
    {
        if (!\is_array($value)) {
            return [];
        }
        $items = array_values(array_filter(array_map(
            static fn (mixed $v): ?string => self::optionalText($v, $maxChars),
            $value,
        )));

        return \array_slice($items, 0, $max);
    }

    /** @return list<array<string, mixed>> */
    public static function rows(mixed $value, string $field, int $max, int $min = 1): array
    {
        $rows = \is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
        if (\count($rows) < $min) {
            throw new \InvalidArgumentException(\sprintf('%s needs at least %d entr%s.', $field, $min, 1 === $min ? 'y' : 'ies'));
        }

        return \array_slice($rows, 0, $max);
    }

    /** El producto detrás de un id, o null con una nota cuando la sesión nunca lo vio. */
    public static function resolve(EnrichmentContext $context, mixed $rawId): ?Product
    {
        $id = \is_scalar($rawId) ? trim((string) $rawId) : '';
        $product = '' === $id ? null : Provenance::product($context->tools->state, $id);
        if (null === $product) {
            $context->note(\sprintf('%s was left off the card: %s', $id, ProvenanceGate::message($id, Provenance::RESOLVE_HINT)));

            return null;
        }

        return $product;
    }

    /**
     * @param list<array<string, mixed>> $enriched
     *
     * @return list<array<string, mixed>>
     *
     * @throws PresentationRefused cuando nada sobrevivió a la proveniencia: una card vacía no se renderiza
     */
    public static function requireAny(array $enriched, string $what): array
    {
        if ([] === $enriched) {
            throw new PresentationRefused(\sprintf('None of the product_ids on this %s were returned by a tool in this session, so nothing can be shown. Look them up first, then call it again.', $what), ProvenanceGate::NAME);
        }

        return $enriched;
    }

    /**
     * Lo que la card muestra de un producto: valores canónicos de la sesión, nunca del modelo.
     *
     * @return array<string, mixed>
     */
    public static function card(Product $product): array
    {
        return array_filter([
            'product_id' => $product->productId,
            'title' => $product->title,
            'brand' => $product->brand,
            'category' => $product->category,
            'price' => $product->price,
            'original_price' => $product->originalPrice,
            'currency' => $product->currency,
            'image_url' => $product->imageUrl,
            'url' => $product->url,
            'in_stock' => $product->inStock,
            'has_options' => $product->hasOptions() ? true : null,
            'option_values' => [] !== $product->optionValues ? $product->optionValues : null,
            'variant_of' => $product->variantOf,
        ], static fn (mixed $v): bool => null !== $v);
    }
}
