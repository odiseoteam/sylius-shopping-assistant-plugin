<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Catalog;

/**
 * Text folding to match what the shopper types against the database without `unaccent` or
 * collations. PHP transliterates with intl; for `LIKE`, each letter that can carry an accent
 * becomes `_`, which works the same in Postgres and MySQL.
 */
final class TextFolder
{
    private const WILDCARD_LETTERS = ['a', 'e', 'i', 'o', 'u', 'n', 'c'];

    /** Words that match any description and narrow nothing. */
    private const STOPWORDS = [
        'de', 'del', 'la', 'el', 'lo', 'los', 'las', 'un', 'una', 'unos', 'unas', 'al', 'en', 'con', 'por', 'para', 'que', 'y', 'o',
        'the', 'a', 'an', 'of', 'for', 'with', 'in', 'to', 'and', 'or',
    ];

    private ?\Transliterator $transliterator = null;

    /** Lowercase, no accents, only letters, digits and spaces. */
    public function fold(string $text): string
    {
        // Creating the transliterator takes milliseconds: one per request.
        $this->transliterator ??= \Transliterator::create('Any-Latin; Latin-ASCII; Lower');
        $ascii = $this->transliterator?->transliterate($text);

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', \is_string($ascii) ? $ascii : mb_strtolower($text)));
    }

    /**
     * Folded words with plurals trimmed to a shared prefix ("árbol", "árboles", "arbolito"), so
     * query and text compare the same way.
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

    /**
     * The query as typed, without its stopwords, for a search engine that analyzes it itself.
     * A query made only of stopwords stays as it was.
     */
    public function withoutStopwords(string $query): string
    {
        $kept = array_filter(
            preg_split('/\s+/u', trim($query)) ?: [],
            fn (string $word): bool => !\in_array($this->fold($word), self::STOPWORDS, true),
        );

        return [] === $kept ? trim($query) : implode(' ', $kept);
    }

    /** A `LIKE` pattern for folded text that matches any accent. */
    public function likePattern(string $folded, bool $anywhere = true): string
    {
        $pattern = str_replace(self::WILDCARD_LETTERS, '_', $folded);

        return $anywhere ? '%' . $pattern . '%' : $pattern;
    }
}
