<?php

declare(strict_types=1);

namespace Malzimail\Participant;

/**
 * Takes everything out of a mail that could contact another computer when the mail is
 * opened, or that could hide such a part. The look (style elements and attributes) stays.
 *
 * Works on single tags and builds no tree, because broken HTML can make a tree grow without
 * limit. Every "<" in the result begins a tag that was written here under a permitted name, or
 * stands in a style before something that cannot begin one: however a browser understands the
 * rest, it cannot find a forbidden element.
 */
final class MailHtml
{
    private const string START = '<!DOCTYPE html><base target="_blank">';

    private const array UNWANTED = ['link', 'meta', 'base', 'embed', 'frame', 'frameset', 'fencedframe',
        'plaintext', ...self::UNWANTED_WITH_CONTENT];
    private const array UNWANTED_WITH_CONTENT = ['script', 'noscript', 'template', 'iframe', 'object', 'portal',
        'audio', 'video', 'noembed', 'noframes', 'xmp'];

    /** Browsers do not look for tags inside these. */
    private const array TEXT_ONLY = ['style', 'title', 'textarea'];

    /** Far more than real mails have. Beyond that the browser of the reader would be busy for a long time. */
    private const int MAX_TAGS = 20_000;
    private const int MAX_ELEMENTS = 200_000;

    /** When these are not closed, a browser opens all of them again in every following paragraph. */
    private const array REOPENED = ['a', 'b', 'big', 'code', 'em', 'font', 'i', 'nobr', 's', 'small', 'strike',
        'strong', 'tt', 'u'];

    // The grammar of the HTML standard. Nothing is read twice ("*+"), so the time grows with the size only.
    private const string NAME_END = '[\t\n\f\r />]';
    private const string ATTRIBUTE = '([^\t\n\f\r />][^\t\n\f\r />=]*+)(?:[\t\n\f\r ]*+=[\t\n\f\r ]*+'
        . '("[^"]*+(?:"|\z)|\'[^\']*+(?:\'|\z)|[^\t\n\f\r >"\'][^\t\n\f\r >]*+)?+)?+';
    private const string COMMENT = '<!--(?:-?>|[^-]*+(?:-(?!-!?>)[^-]*+)*+(?:--!?>|\z))|<(?:[!?]|/(?=[^a-z]))[^>]*+>?+';

    /** @return string a complete document */
    public static function harmless(string $html): string
    {
        $attributes = '((?:[\t\n\f\r /]++|' . self::ATTRIBUTE . ')*+)(>|\z)';
        $closed = implode('|', [...self::TEXT_ONLY, ...self::UNWANTED_WITH_CONTENT]);
        $clean = preg_replace_callback(
            '~' . self::COMMENT
                . "|<($closed)(?=" . self::NAME_END . ")$attributes"
                . '([^<]*+(?:<(?!/\1' . self::NAME_END . ')[^<]*+)*+)'
                . '|<(/?+[a-z][^\t\n\f\r />]*+)' . $attributes
                . '|<~i',
            self::token(...),
            $html,
        );

        return self::START . ($clean === null || self::isExhausting($clean)
            ? htmlspecialchars(strip_tags($html), double_encode: false)
            : $clean);
    }

    /** Estimates how many elements a browser would make of it. */
    private static function isExhausting(string $clean): bool
    {
        if (substr_count($clean, '<') > self::MAX_TAGS) {
            return true;
        }
        preg_match_all('~<(/?)([a-z][^ />]*+)~i', $clean, $tags, PREG_SET_ORDER);
        $open = array_fill_keys(self::REOPENED, 0);
        $unclosed = 0;
        $elements = 0;
        foreach ($tags as [, $slash, $tag]) {
            $name = strtolower($tag);
            $change = match (true) {
                !isset($open[$name]) => 0,
                $slash === '' => 1,
                default => -min(1, $open[$name]),
            };
            if ($change !== 0) {
                $open[$name] += $change;
                $unclosed += $change;
            }
            $elements += 1 + $unclosed;
        }

        return $elements > self::MAX_ELEMENTS;
    }

    /** @param array<string> $match */
    private static function token(array $match): string
    {
        if ($match[0] === '<') {
            return '&lt;';
        }
        if (($match[1] ?? '') !== '') {
            $name = strtolower($match[1]);
            $content = $name === 'style' ? self::styles($match[6]) : self::escaped($match[6]);

            return in_array($name, self::TEXT_ONLY, true) ? self::tag($match[1], $match[2], $match[5]) . $content : '';
        }

        return isset($match[7]) ? self::tag($match[7], $match[8], $match[11]) : '';
    }

    /** @param string $end ">", or nothing when the mail ends within the tag: browsers ignore such a tag */
    private static function tag(string $name, string $attributes, string $end): string
    {
        if ($end === '' || in_array(strtolower(ltrim($name, '/')), self::UNWANTED, true)) {
            return '';
        }

        return '<' . self::escaped($name) . ($name[0] === '/' ? '' : self::attributes($attributes)) . '>';
    }

    private static function attributes(string $source): string
    {
        $parts = '~[\t\n\f\r /]++(\z)?|' . self::ATTRIBUTE . '~';

        return (string) preg_replace_callback($parts, self::attribute(...), $source);
    }

    /** @param array<string> $match */
    private static function attribute(array $match): string
    {
        if (!isset($match[2])) {
            return isset($match[1]) && str_ends_with($match[0], '/') ? '/' : '';
        }
        if ($match[2][0] === '=') {
            return '';
        }
        $value = $match[3] ?? '';
        if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
            $value = trim($value, $value[0]);
        }

        return ' ' . self::escaped($match[2])
            . (isset($match[3]) ? '="' . str_replace('"', '&quot;', self::escaped($value)) . '"' : '');
    }

    private static function escaped(string $text): string
    {
        return str_replace('<', '&lt;', $text);
    }

    /** Old mails hide their styles in a comment, which is not needed any more. */
    private static function styles(string $css): string
    {
        return (string) preg_replace('~<(?=[a-z/!?])~i', '\\\\3c ', str_replace('<!--', '', $css));
    }
}
