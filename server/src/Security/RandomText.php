<?php

declare(strict_types=1);

namespace Malzimail\Security;

/** Unguessable, easy to read random text (no 0/o, 1/l). */
final class RandomText
{
    private const string ALPHABET = 'abcdefghijkmnpqrstuvwxyz23456789';

    public static function generate(int $length): string
    {
        $text = '';
        for ($i = 0; $i < $length; $i++) {
            $text .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $text;
    }
}
