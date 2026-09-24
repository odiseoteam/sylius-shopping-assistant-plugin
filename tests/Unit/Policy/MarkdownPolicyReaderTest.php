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
        $hits = $this->reader->search('quiero devolver un producto', 3);

        self::assertCount(1, $hits);
        self::assertSame('policy:devoluciones', $hits[0]->policyId);
        self::assertSame('Cambios y devoluciones', $hits[0]->title);
        self::assertSame('/pages/devoluciones', $hits[0]->url);
        self::assertStringContainsString('30 días', $hits[0]->content);
        self::assertStringNotContainsString('**', $hits[0]->content);
        self::assertStringNotContainsString('](/ayuda)', $hits[0]->content);
        self::assertStringContainsString('hasta 10 días hábiles', $hits[0]->content);
    }

    public function testAFileWithoutFrontmatterTakesItsNameAndFirstHeading(): void
    {
        $hits = $this->reader->search('cuánto tarda el envío', 3);

        self::assertNotEmpty($hits);
        self::assertSame('policy:envios', $hits[0]->policyId);
        self::assertSame('Envíos', $hits[0]->title);
        self::assertNull($hits[0]->url);
    }

    public function testAMissingDirectoryIsAnEmptyCorpus(): void
    {
        $reader = new MarkdownPolicyReader(__DIR__ . '/Resources/no-such-dir', new LexicalPolicyRanker());

        self::assertSame([], $reader->search('devoluciones', 3));
    }
}
