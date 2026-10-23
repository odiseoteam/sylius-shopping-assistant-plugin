<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Settings;

use Odiseo\SyliusShoppingAssistantPlugin\Settings\ModelChoices;
use PHPUnit\Framework\TestCase;

final class ModelChoicesTest extends TestCase
{
    public function testAModelIsShownWithItsLabelAndProvider(): void
    {
        self::assertSame('Claude Haiku 5.5 (Anthropic)', ModelChoices::describe('claude-haiku-5-5'));
        self::assertSame('OpenAI Luna (OpenAI)', ModelChoices::describe('gpt-5.6-luna'));
    }

    public function testAnUnlistedModelKeepsItsIdAndTheProviderItsNameGivesAway(): void
    {
        self::assertSame('claude-opus-5-5 (Anthropic)', ModelChoices::describe('claude-opus-5-5'));
        self::assertSame('gpt-5.4-mini (OpenAI)', ModelChoices::describe('gpt-5.4-mini'));
        self::assertSame('mistral-large', ModelChoices::describe('mistral-large'));
    }
}
