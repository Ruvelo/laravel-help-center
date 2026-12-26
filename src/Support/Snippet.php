<?php

declare(strict_types=1);

namespace Ruvelo\HelpCenter\Support;

use Illuminate\Support\Str;
use Ruvelo\HelpCenter\Models\Article;

/**
 * Search snippets: a window of text around the first match, escaped, with
 * every query word wrapped in <mark>.
 */
final class Snippet
{
    public static function around(string $text, string $query, int $radius = 90): string
    {
        foreach (Article::words($query) as $word) {
            $excerpt = Str::excerpt($text, $word, ['radius' => $radius, 'omission' => '…']);
            if (is_string($excerpt) && $excerpt !== '') {
                // Start and end on whole words.
                return preg_replace(['/^…\S*\s+/u', '/\s+\S*…$/u'], ['…', '…'], $excerpt) ?? $excerpt;
            }
        }

        return Str::limit($text, $radius * 2, '…', preserveWords: true);
    }

    /**
     * Escaped HTML with the query's words highlighted.
     */
    public static function highlight(string $text, string $query): string
    {
        $words = array_map(fn (string $word) => preg_quote($word, '/'), Article::words($query));

        if ($words === []) {
            return e($text);
        }

        // Split the raw text on the words, then escape each piece: marking
        // after escaping would highlight inside entities ("&amp;" for "amp").
        $parts = preg_split('/('.implode('|', $words).')/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return e($text);
        }

        $html = '';
        foreach ($parts as $i => $part) {
            $html .= $i % 2 === 1 ? '<mark>'.e($part).'</mark>' : e($part);
        }

        return $html;
    }

    /**
     * The article's best snippet for the query, as safe HTML.
     */
    public static function for(Article $article, string $query): string
    {
        $text = $article->plainText();

        foreach (Article::words($query) as $word) {
            if (mb_stripos($text, $word) !== false) {
                return self::highlight(self::around($text, $query), $query);
            }
        }

        return self::highlight($article->summary(180), $query);
    }
}
