<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Policy;

use Odiseo\SyliusShoppingAssistantPlugin\Port\PolicyReader;

/**
 * Lector por defecto: un archivo Markdown por política en un directorio, con frontmatter
 * `id`, `title` y `url` (los tres opcionales: sin ellos valen el nombre del archivo, el
 * primer título y nada). Un directorio inexistente o vacío es un corpus vacío, no un error:
 * el modelo dice que la tienda no publicó esa política.
 */
final class MarkdownPolicyReader implements PolicyReader
{
    public function __construct(
        private readonly string $directory,
        private readonly LexicalPolicyRanker $ranker,
    ) {
    }

    public function search(string $query, int $limit): array
    {
        return $this->ranker->rank($query, $this->documents(), $limit);
    }

    /** @return iterable<PolicyDocument> */
    private function documents(): iterable
    {
        $files = is_dir($this->directory) ? glob(rtrim($this->directory, '/').'/*.md') : false;
        foreach (false === $files ? [] : $files as $file) {
            $raw = file_get_contents($file);
            if (false === $raw) {
                continue;
            }
            [$meta, $body] = $this->split($raw);
            $slug = basename($file, '.md');
            $title = $meta['title'] ?? $this->firstHeading($body) ?? $slug;

            yield new PolicyDocument(
                id: 'policy:'.($meta['id'] ?? $slug),
                title: $title,
                body: $this->plain($body),
                url: $meta['url'] ?? null,
            );
        }
    }

    /** @return array{0: array<string, string>, 1: string} */
    private function split(string $raw): array
    {
        if (1 !== preg_match('/\A---\s*\n(.*?)\n---\s*\n?(.*)\z/su', $raw, $m)) {
            return [[], $raw];
        }

        $meta = [];
        foreach (preg_split('/\R/u', $m[1]) ?: [] as $line) {
            if (1 === preg_match('/^([A-Za-z_][\w-]*)\s*:\s*(.*)$/u', $line, $kv)) {
                $meta[strtolower($kv[1])] = trim($kv[2], " \t\"'");
            }
        }

        return [$meta, $m[2]];
    }

    private function firstHeading(string $body): ?string
    {
        return 1 === preg_match('/^#{1,6}\s+(.+)$/mu', $body, $m) ? trim($m[1]) : null;
    }

    /** Markdown a texto llano: fuera marcas de título, énfasis, links e imágenes. */
    private function plain(string $body): string
    {
        $text = preg_replace([
            '/^#{1,6}\s+/mu',
            '/!\[[^\]]*\]\([^)]*\)/u',
            '/\[([^\]]+)\]\([^)]*\)/u',
            '/[*_`>]+/u',
        ], ['', '', '$1', ''], $body) ?? $body;

        return trim((string) preg_replace('/[ \t]+/u', ' ', (string) preg_replace('/\n{2,}/u', "\n", $text)));
    }
}
