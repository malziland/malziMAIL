<?php

declare(strict_types=1);

namespace Malzimail\Admin;

/** One line of the system check as plain text; the page and admin.js only add the colour. */
final readonly class CheckLine
{
    private function __construct(public string $state, public string $text, public string $note = '')
    {
    }

    public static function ok(string $note = ''): self
    {
        return new self('ok', '✓ ok', $note === '' ? '' : "($note)");
    }

    public static function bad(string $text): self
    {
        return new self('bad', '● ' . $text);
    }

    public static function warn(string $text): self
    {
        return new self('warn', '● ' . $text);
    }

    /** Neither good nor bad: there is nothing to measure yet. */
    public static function none(string $text): self
    {
        return new self('none', $text);
    }
}
