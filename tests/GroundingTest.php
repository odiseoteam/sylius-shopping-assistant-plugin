<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Tests;

use Odiseo\AiConversationalAgentBundle\Grounding\GroundingRule;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\SyliusShoppingAssistantPlugin\Tests\Fixture\ShoppingAssistantBuilder;
use PHPUnit\Framework\TestCase;

/** Las reglas de grounding con el lexicón en español de esta tienda. */
final class GroundingTest extends TestCase
{
    public function testAPolicyQuestionForcesSearchPolicies(): void
    {
        $rule = $this->rule('policy');

        self::assertNotNull($rule->fires('¿Cómo hago una devolución?', new TurnState()));
        self::assertNull($rule->fires('quiero un tren de madera', new TurnState()));
    }

    public function testAnOrderQuestionForcesGetOrders(): void
    {
        $rule = $this->rule('orders');

        self::assertNotNull($rule->fires('¿dónde está mi pedido?', new TurnState()));
        self::assertNull($rule->fires('busco un pedido de bochas', new TurnState()), 'a term without a cue does not fire');
    }

    public function testAnUnseenProductCodeForcesItsDetails(): void
    {
        $rule = $this->rule('catalog');
        $state = new TurnState();

        self::assertSame(['product_id' => '6VAL24_ORO'], $rule->fires('me interesa el 6VAL24_ORO', $state));
        self::assertSame(['product_id' => '1110126920'], $rule->fires('tenés el 1110126920?', $state));
        self::assertNull($rule->fires('quiero algo para un nene de 5 años', $state));
    }

    private function rule(string $name): GroundingRule
    {
        foreach ((new ShoppingAssistantBuilder())->capabilities->groundingRules() as $rule) {
            if ($rule->name === $name) {
                return $rule;
            }
        }

        self::fail(\sprintf('no grounding rule named %s', $name));
    }
}
