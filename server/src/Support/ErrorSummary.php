<?php

declare(strict_types=1);

namespace Malzimail\Support;

/**
 * Describes an error for the log. The text of a database error quotes addresses, names or parts of
 * mails, so only its numbers are used. Texts are taken from this program alone: they name no values.
 */
final class ErrorSummary
{
    public static function of(\Throwable $error): string
    {
        $place = $error::class . ' in ' . basename($error->getFile()) . ':' . $error->getLine();
        if ($error instanceof \PDOException) {
            return $place . ' SQLSTATE ' . self::word($error->errorInfo[0] ?? '')
                . ' error ' . self::word($error->errorInfo[1] ?? $error->getCode());
        }
        $isOurs = $error::class === \RuntimeException::class || str_starts_with($error::class, 'Malzimail\\');

        return $isOurs ? $place . ' ' . $error->getMessage() : $place;
    }

    private static function word(mixed $code): string
    {
        return is_int($code) || (is_string($code) && ctype_alnum($code)) ? (string) $code : '-';
    }
}
