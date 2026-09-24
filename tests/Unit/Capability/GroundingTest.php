<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Capability;

use Odiseo\AiConversationalAgentBundle\Grounding\GroundingRule;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use PHPUnit\Framework\TestCase;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\ShoppingAssistantBuilder;

/** Grounding rules with a store lexicon. */
final class GroundingTest extends TestCase
{
    public function testAPolicyQuestionForcesSearchPolicies(): void
    {
        $rule = $this->rule('policy');

        self::assertNotNull($rule->fires('How do I return something?', new TurnState()));
        self::assertNull($rule->fires('I want a wooden train', new TurnState()));
    }

    public function testAnOrderQuestionForcesGetOrders(): void
    {
        $rule = $this->rule('orders');

        self::assertNotNull($rule->fires('where is my order?', new TurnState()));
        self::assertNull($rule->fires('looking for an order of baubles', new TurnState()), 'a term without a cue does not fire');
    }

    public function testAnUnseenProductCodeForcesItsDetails(): void
    {
        $rule = $this->rule('catalog');
        $state = new TurnState();

        self::assertSame(['product_id' => '6VAL24_GOLD'], $rule->fires('I like the 6VAL24_GOLD', $state));
        self::assertSame(['product_id' => '1110126920'], $rule->fires('do you have 1110126920?', $state));
        self::assertNull($rule->fires('something for a 5 year old', $state));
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
