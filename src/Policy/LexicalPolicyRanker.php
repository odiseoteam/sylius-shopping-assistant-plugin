<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Policy;

use Odiseo\SyliusShoppingAssistantPlugin\Model\Policy;

/**
 * Ranking léxico en memoria para un corpus chico de políticas, sea cual sea su origen: cada
 * documento se puntúa por las apariciones de los términos de la consulta (el título pesa
 * más) y se devuelve el tramo del texto alrededor del primer término encontrado.
 */
final class LexicalPolicyRanker
{
    private const PASSAGE_CHARS = 1200;

    /**
     * @param iterable<PolicyDocument> $documents
     *
     * @return list<Policy>
     */
    public function rank(string $query, iterable $documents, int $limit): array
    {
        $terms = $this->terms($query);
        if ([] === $terms) {
            return [];
        }

        $scored = [];
        foreach ($documents as $document) {
            $haystack = mb_strtolower($document->title.' '.$document->body);
            $title = mb_strtolower($document->title);

            $score = 0;
            foreach ($terms as $term) {
                $score += mb_substr_count($haystack, $term) + (str_contains($title, $term) ? 3 : 0);
            }
            if ($score > 0) {
                $scored[] = [$score, $document];
            }
        }

        usort($scored, static fn (array $a, array $b): int => $b[0] <=> $a[0]);

        $policies = [];
        foreach (\array_slice($scored, 0, $limit) as [, $document]) {
            $policies[] = new Policy(
                policyId: $document->id,
                title: $document->title,
                content: $this->passage($document->body, $terms),
                url: $document->url,
            );
        }

        return $policies;
    }

    /** @return list<string> */
    private function terms(string $query): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($query)) ?: [];

        return array_values(array_unique(array_filter($words, static fn (string $w): bool => mb_strlen($w) >= 3)));
    }

    /** @param list<string> $terms */
    private function passage(string $body, array $terms): string
    {
        $lowered = mb_strtolower($body);
        $start = 0;
        foreach ($terms as $term) {
            $pos = mb_strpos($lowered, $term);
            if (false !== $pos) {
                $start = max(0, $pos - 200);
                break;
            }
        }

        $passage = mb_substr($body, $start, self::PASSAGE_CHARS);

        return ($start > 0 ? '…' : '').$passage.(mb_strlen($body) > $start + self::PASSAGE_CHARS ? '…' : '');
    }
}
