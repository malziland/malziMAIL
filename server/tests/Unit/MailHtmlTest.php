<?php

declare(strict_types=1);

namespace Malzimail\Tests\Unit;

use Dom\HTMLDocument;
use Malzimail\Participant\MailHtml;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MailHtmlTest extends TestCase
{
    private const string FORBIDDEN = 'link, meta, template, noscript, iframe, frame, frameset, embed, object,'
        . 'base[href]';

    /** @return array<string, array{string}> */
    public static function contacts(): array
    {
        $link = '<link rel=preconnect href="https://evil.test">';

        return [
            'plain' => [$link],
            'upper case' => ['<LiNk REL="PRECONNECT" HREF="https://evil.test">'],
            'slashes' => ['<link/rel=preconnect/href=https://evil.test>'],
            'never closed' => ['<p>a<link rel=preconnect href="https://evil.test"'],
            'after the end' => ["</body></html>$link"],
            'inside a list' => ["<select>$link</select>"],
            'without scripts' => ["<noscript>$link</noscript>"],
            'shadow tree' => ["<div><template shadowrootmode=open>$link</template></div>"],
            'nested template' => ["<template><template shadowrootmode=open>$link</template></template>"],
            'inner page' => ['<iframe srcdoc="' . htmlspecialchars($link) . '"></iframe>'],
            'changed by reading twice' => ['<math><mtext><table><mglyph><style><!--</style><img title="--&gt;'
                . htmlspecialchars($link) . '">'],
            'redirect' => ['<META http-equiv=refresh content="0;url=https://evil.test">'],
            'name lookup' => ['<meta http-equiv=x-dns-prefetch-control content=on>'],
            'frames' => ['<frameset><frame src="https://evil.test"></frameset>'],
            'plug-in' => ['<embed src="https://evil.test"><object data="https://evil.test"></object>'],
            'base address' => ['<base href="https://evil.test/">'],
        ];
    }

    #[DataProvider('contacts')]
    public function testNothingContactsAnotherComputer(string $html): void
    {
        $result = MailHtml::harmless($html);
        $page = HTMLDocument::createFromString($result, LIBXML_NOERROR, 'UTF-8');
        self::assertCount(0, $page->querySelectorAll(self::FORBIDDEN), $result);
        self::assertDoesNotMatchRegularExpression('~<(frame|embed|object)~i', $result);
        self::assertSame($result, MailHtml::harmless($result));
    }

    public function testTheLookStays(): void
    {
        $mail = '<html lang="de"><head><style>@media (max-width: 600px) { p > b { color: red } }</style></head>'
            . '<body bgcolor="#eee" style="margin:0"><p class="a" style="color:blue">Grüße &amp; <b>Code</b><br/>x</p>'
            . '<a href="https://x.test/?a=1&amp;b=2" title="1 > 0">Link</a><img src="data:image/png;base64,AA==">'
            . '<svg viewBox="0 0 9 9"><path d="M0 0"/></svg><input disabled></body></html>';
        self::assertSame('<!DOCTYPE html><base target="_blank">' . $mail, MailHtml::harmless($mail));
    }

    /** @return array<string, array{string, string}> */
    public static function spellings(): array
    {
        return [
            'quotes' => ["<p title='say \"a\"' class=big id = x>", '<p title="say &quot;a&quot;" class="big" id="x">'],
            'unquoted address' => ['<a href=https://x.test/a/>b</a>', '<a href="https://x.test/a/">b</a>'],
            'attribute over several lines' => ["<p\n\tclass=\"a\"\r\n>x</P >", '<p class="a">x</P>'],
            'attribute without a name' => ['<p =x class=a>b', '<p class="a">b'],
            'tag in a value' => ['<p title="<link rel=x>">a', '<p title="&lt;link rel=x>">a'],
            'tag in an unquoted value' => ['<p title=<link>a', '<p title="&lt;link">a'],
            'tag in a tag name' => ['<p<link rel=x>a', '<p&lt;link rel="x">a'],
            'stray brackets' => ['1 < 2 <3 </', '1 &lt; 2 &lt;3 &lt;/'],
            'half a tag' => ['a<p title="x', 'a'],
            'Outlook parts' => [
                '<!DOCTYPE html><?xml version="1.0"?><!--[if mso]><i><![endif]-->a'
                    . '<!--[if !mso]><!--><b>b</b><!--<![endif]-->',
                'a<b>b</b>',
            ],
            'odd comments' => ['<!-->a<!--->b<!-- - -- > --!>c<!>d</ x>e<!-- never closed <p>', 'abcde'],
            'old style block' => ['<style><!-- p { color: red } --></style>', '<style> p { color: red } --></style>'],
            'style with bracket' => [
                '<style>@media (width < 600px) { p::after { content: "</b" } }</style>',
                '<style>@media (width < 600px) { p::after { content: "\3c /b" } }</style>',
            ],
            'bracket from two parts' => ['<style><<!--/b></style>', '<style>\3c /b></style>'],
            'title' => ['<title>a <b> & b</title>', '<title>a &lt;b> & b</title>'],
            'script' => ['a<script type=x>if (a<b) "</p>"</script >b', 'ab'],
            'replaced by a picture' => ['<video src=x><p>no video</p></video><img src="data:,">', '<img src="data:,">'],
        ];
    }

    #[DataProvider('spellings')]
    public function testUnusualHtmlKeepsItsMeaning(string $html, string $expected): void
    {
        self::assertSame('<!DOCTYPE html><base target="_blank">' . $expected, MailHtml::harmless($html));
    }

    public function testBlankLinesAtTheStartOfPreformattedTextStay(): void
    {
        foreach (['pre', 'listing', 'textarea'] as $name) {
            $text = "<$name>" . str_repeat("\n", 12) . 'Wichtig</' . $name . '><b>fett</b>';
            self::assertStringEndsWith($text, MailHtml::harmless($text));
        }
    }

    /** @return array<string, array{\Closure(): string}> */
    public static function exhaustingMails(): array
    {
        $many = static fn (string $part, int $count): string
            => implode('', array_map(static fn (int $i) => str_replace('#', (string) $i, $part), range(1, $count)));

        return [
            'reopened formatting' => [static fn () => $many('<p><b a=#>', 1000)],
            'a megabyte of formatting' => [static fn () => $many('<p><b a=#>', 70_000)],
            'attributes' => [static fn () => '<p ' . $many('a# ', 130_000) . '>x'],
            'nesting' => [static fn () => str_repeat('<div>', 200_000)],
            'brackets' => [static fn () => str_repeat('<', 1_048_576)],
            'open comments' => [static fn () => str_repeat('<!--', 262_144)],
            'open quotes' => [static fn () => str_repeat('<p a="', 174_000)],
            'open style' => [static fn () => str_repeat('<style>', 149_000)],
            'almost closed' => [static fn () => '<style>' . str_repeat('</styl', 174_000)],
            'spaces' => [static fn () => '<p a' . str_repeat(' ', 1_000_000)],
            'spaces before values' => [static fn () => '<p' . str_repeat(' a  =  ', 149_000)],
            'long value' => [static fn () => '<p title="' . str_repeat('"', 1_000_000)],
        ];
    }

    /** @param \Closure(): string $mail */
    #[DataProvider('exhaustingMails')]
    public function testNoMailCanExhaustTheServer(\Closure $mail): void
    {
        $html = $mail();
        memory_reset_peak_usage();
        $memory = memory_get_usage();
        $start = self::cpuSeconds();
        MailHtml::harmless($html);
        self::assertLessThan(1.0, self::cpuSeconds() - $start);
        self::assertLessThan(40, (memory_get_peak_usage() - $memory) / 1_048_576);
    }

    public function testAMailThatWouldExhaustTheBrowserIsShownAsText(): void
    {
        $many = static fn (string $part, int $count): string
            => implode('', array_map(static fn (int $i) => str_replace('#', (string) $i, $part), range(1, $count)));
        $mails = [
            str_repeat('<div>', 20_001),
            $many('<p><b a=#>', 1000),
            $many('<p><b a=#></b1>', 1000),
            $many('<p><B a=#>', 1000),
            $many('<p><nobr a=#>', 1000),
            $many('<p><small a=#>', 1000),
            str_repeat('</b>', 1000) . $many('<p><b a=#>', 1000),
            $many('<font size=#>', 900) . str_repeat('<p>', 900) . str_repeat('</font>', 900),
        ];
        foreach ($mails as $mail) {
            $text = "<link rel=preconnect href='https://evil.test'>Code 4711 &amp; <b>mehr</b>";
            self::assertSame(
                '<!DOCTYPE html><base target="_blank">Code 4711 &amp; mehr',
                MailHtml::harmless($mail . $text),
            );
        }
    }

    public function testAMailThatIsTooMuchForTheServerIsShownAsText(): void
    {
        $limit = (string) ini_set('pcre.backtrack_limit', '1');
        try {
            $result = MailHtml::harmless('<p>a &amp; <b>b</b><link rel=preconnect href="https://evil.test"></p>');
        } finally {
            ini_set('pcre.backtrack_limit', $limit);
        }
        self::assertSame('<!DOCTYPE html><base target="_blank">a &amp; b', $result);
    }

    public function testALongNewsletterKeepsItsLook(): void
    {
        // With closed formatting, and with the unclosed kind that old programs write.
        $row = '<tr><td style="color:red"><font size="2"><a href="https://x.test/"><b>Titel</b></a></font><br>'
            . '</td></tr>';
        $mail = str_repeat('<font size="2"><b>', 3) . '<table>' . str_repeat($row, 1500) . '</table>';
        self::assertSame('<!DOCTYPE html><base target="_blank">' . $mail, MailHtml::harmless($mail));
    }

    private static function cpuSeconds(): float
    {
        /** @var array<string, int> $usage */
        $usage = getrusage();

        return $usage['ru_utime.tv_sec'] + $usage['ru_utime.tv_usec'] / 1_000_000;
    }
}
