<?php

declare(strict_types=1);

namespace Malzimail\Http;

/** Strict headers for every response. A response that brings its own CSP keeps it. */
final class SecurityHeaders
{
    /** SHA-256 of the theme snippet, the only inline script (templates/theme-init.html). */
    public const string THEME_INIT_HASH = 'sha256-1qDDxG61oeR7u05w+juAc+BzZO81tMiw8zlqYB6Q8iw=';

    private const array COMMON = [
        'strict-transport-security' => 'max-age=31536000; includeSubDomains',
        'x-content-type-options' => 'nosniff',
        'x-frame-options' => 'DENY',
        'referrer-policy' => 'strict-origin-when-cross-origin',
        'permissions-policy' => 'camera=(), microphone=(), geolocation=()',
        'cache-control' => 'no-store',
    ];

    public static function apply(Response $response): Response
    {
        $headers = [...self::COMMON, ...$response->headers];
        $isHtml = str_contains($headers['content-type'] ?? '', 'text/html');
        if ($isHtml && !isset($headers['content-security-policy'])) {
            $headers['content-security-policy'] = "default-src 'self'; script-src 'self' '" . self::THEME_INIT_HASH
                . "'; style-src 'self'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; "
                . "frame-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; "
                . "frame-ancestors 'none';";
        }

        return $response->withHeaders($headers);
    }
}
