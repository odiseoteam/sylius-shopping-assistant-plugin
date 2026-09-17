<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Search;

/**
 * Normalización de texto para comparar lo que escribe el comprador con lo que hay en la base
 * sin depender de `unaccent` ni de la collation: en PHP se translitera con intl; para el
 * `LIKE` cada letra acentuable pasa a `_`, que funciona igual en Postgres y MySQL.
 */
final class TextFolder
{
    private const WILDCARD_LETTERS = ['a', 'e', 'i', 'o', 'u', 'n', 'c'];

    /** Palabras que no discriminan nada y matchean en cualquier descripción. */
    private const STOPWORDS = [
        'de', 'del', 'la', 'el', 'lo', 'los', 'las', 'un', 'una', 'unos', 'unas', 'al', 'en', 'con', 'por', 'para', 'que', 'y', 'o',
        'the', 'a', 'an', 'of', 'for', 'with', 'in', 'to', 'and', 'or',
    ];

    private ?\Transliterator $transliterator = null;

    /** Minúsculas y sin acentos, sólo letras, dígitos y espacios. */
    public function fold(string $text): string
    {
        // Crear el transliterador cuesta milisegundos: uno solo por request.
        $this->transliterator ??= \Transliterator::create('Any-Latin; Latin-ASCII; Lower');
        $ascii = $this->transliterator?->transliterate($text);

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', \is_string($ascii) ? $ascii : mb_strtolower($text)));
    }

    /**
     * Palabras plegadas y con el plural recortado: prefijo compartido entre "árbol", "árboles"
     * y "arbolito", así la consulta y el texto se comparan igual.
     *
     * @return list<string>
     */
    public function words(string $text): array
    {
        $words = [];
        foreach (explode(' ', $this->fold($text)) as $word) {
            if (\strlen($word) < 2 || \in_array($word, self::STOPWORDS, true)) {
                continue;
            }
            if (\strlen($word) > 3 && str_ends_with($word, 's')) {
                $word = substr($word, 0, -1);
            }
            if (\strlen($word) > 3 && str_ends_with($word, 'e') && str_contains('lnrdjzs', $word[-2])) {
                $word = substr($word, 0, -1);
            }
            $words[] = $word;
        }

        return array_values(array_unique($words));
    }

    /** El patrón de `LIKE` que deja pasar cualquier acento de un texto ya plegado. */
    public function likePattern(string $folded, bool $anywhere = true): string
    {
        $pattern = str_replace(self::WILDCARD_LETTERS, '_', $folded);

        return $anywhere ? '%'.$pattern.'%' : $pattern;
    }
}
