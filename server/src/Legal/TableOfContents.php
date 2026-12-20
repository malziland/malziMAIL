<?php

declare(strict_types=1);

namespace Malzimail\Legal;

/** Gives every section heading an anchor and lists the headings for the clickable overview. */
final readonly class TableOfContents
{
    /** @param array<string, string> $entries anchor => heading as plain text */
    private function __construct(public string $html, public array $entries)
    {
    }

    public static function from(string $html): self
    {
        $entries = [];
        $marked = preg_replace_callback('~<h2>(.*?)</h2>~s', static function (array $match) use (&$entries): string {
            $anchor = 'abschnitt-' . (count($entries) + 1);
            $entries[$anchor] = html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5);

            return '<h2 id="' . $anchor . '">' . $match[1] . '</h2>';
        }, $html) ?? $html;

        return new self($marked, $entries);
    }
}
