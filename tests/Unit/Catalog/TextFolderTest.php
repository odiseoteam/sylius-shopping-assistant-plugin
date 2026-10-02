<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Catalog;

use Odiseo\SyliusShoppingAssistantPlugin\Catalog\TextFolder;
use PHPUnit\Framework\TestCase;

final class TextFolderTest extends TestCase
{
    public function testFoldDropsCaseAccentsAndPunctuation(): void
    {
        self::assertSame('arbol de navidad 180cm nandu', (new TextFolder())->fold('Árbol de Navidad — 180cm ¡Ñandú!'));
    }

    public function testWordsShareAPrefixAcrossPlurals(): void
    {
        $folder = new TextFolder();

        self::assertSame(['arbol', 'navidad'], $folder->words('ÁRBOLES DE NAVIDAD'));
        self::assertSame(['arbol', 'navidad'], $folder->words('arbol navidad'));
        self::assertSame(['mes', 'grand', 'luz'], $folder->words('meses grandes luz'));
    }

    public function testStopwordsLeaveTheQueryAsTyped(): void
    {
        $folder = new TextFolder();

        self::assertSame('Ositos peluche', $folder->withoutStopwords('Ositos de peluche'));
        self::assertSame('gift kid', $folder->withoutStopwords('a gift for a kid'));
        self::assertSame('de la', $folder->withoutStopwords('de la'));
    }

    public function testLikePatternWildcardsEveryAccentableLetter(): void
    {
        $folder = new TextFolder();

        self::assertSame('%_rb_l%', $folder->likePattern('arbol'));
        self::assertSame('j_g__t_r__', $folder->likePattern($folder->fold('Juguetería'), false));
    }
}
