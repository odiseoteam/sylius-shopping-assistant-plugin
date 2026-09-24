<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Policy;

use Odiseo\SyliusShoppingAssistantPlugin\Policy\LexicalPolicyRanker;
use Odiseo\SyliusShoppingAssistantPlugin\Policy\MarkdownPolicyReader;
use PHPUnit\Framework\TestCase;

final class MarkdownPolicyReaderTest extends TestCase
{
    private MarkdownPolicyReader $reader;

    protected function setUp(): void
    {
        $this->reader = new MarkdownPolicyReader(__DIR__ . '/Resources/policies', new LexicalPolicyRanker());
    }

    public function testFrontmatterNamesThePolicyAndMarkdownIsFlattened(): void
    {
        $hits = $this->reader->search('I want to return a product', 3);

        self::assertCount(1, $hits);
        self::assertSame('policy:returns', $hits[0]->policyId);
        self::assertSame('Returns and exchanges', $hits[0]->title);
        self::assertSame('/pages/returns', $hits[0]->url);
        self::assertStringContainsString('30 days', $hits[0]->content);
        self::assertStringNotContainsString('**', $hits[0]->content);
        self::assertStringNotContainsString('](/help)', $hits[0]->content);
        self::assertStringContainsString('up to 10 business days', $hits[0]->content);
    }

    public function testAFileWithoutFrontmatterTakesItsNameAndFirstHeading(): void
    {
        $hits = $this->reader->search('how long does shipping take', 3);

        self::assertNotEmpty($hits);
        self::assertSame('policy:shipping', $hits[0]->policyId);
        self::assertSame('Shipping', $hits[0]->title);
        self::assertNull($hits[0]->url);
    }

    public function testAMissingDirectoryIsAnEmptyCorpus(): void
    {
        $reader = new MarkdownPolicyReader(__DIR__ . '/Resources/no-such-dir', new LexicalPolicyRanker());

        self::assertSame([], $reader->search('returns', 3));
    }
}
