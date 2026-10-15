<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Eval;

use Odiseo\AiConversationalAgentBundle\Eval\EvalCase;
use Odiseo\AiConversationalAgentBundle\Eval\Grader\GraderInterface;
use Odiseo\AiConversationalAgentBundle\Eval\TurnRecording;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;

/**
 * The cart a case ended with, as the environment read it back: which products are in it (a
 * variant counts for its family) and how many units it holds.
 */
final class CartGrader implements GraderInterface
{
    public function keys(): array
    {
        return ['cart_contains', 'cart_not_contains', 'cart_item_count'];
    }

    public function grade(EvalCase $case, TurnRecording $recording): array
    {
        $expected = $case->expected;
        $cart = Scalar::keyed($recording->endState['cart'] ?? $recording->state['cart'] ?? null);
        $ids = [];
        foreach (Scalar::rows($cart['items'] ?? null) as $line) {
            $ids[] = Scalar::string($line['product_id'] ?? null);
            if (isset($line['variant_of'])) {
                $ids[] = Scalar::string($line['variant_of']);
            }
        }
        $shown = [] === $ids ? 'an empty cart' : implode(', ', array_unique($ids));

        $failures = [];
        foreach (self::ids($expected['cart_contains'] ?? null) as $id) {
            if (!\in_array($id, $ids, true)) {
                $failures[] = \sprintf('expected %s in the cart; found %s', $id, $shown);
            }
        }
        foreach (self::ids($expected['cart_not_contains'] ?? null) as $id) {
            if (\in_array($id, $ids, true)) {
                $failures[] = \sprintf('%s is in the cart and must not be', $id);
            }
        }
        if (isset($expected['cart_item_count']) && Scalar::int($cart['item_count'] ?? null) !== Scalar::int($expected['cart_item_count'])) {
            $failures[] = \sprintf('expected %d units in the cart; found %d', Scalar::int($expected['cart_item_count']), Scalar::int($cart['item_count'] ?? null));
        }

        return $failures;
    }

    /** @return list<string> */
    private static function ids(mixed $value): array
    {
        return \is_array($value) ? Scalar::strings($value) : (null === $value ? [] : [Scalar::string($value)]);
    }
}
