<?php

declare(strict_types=1);

namespace Malzimail\Google;

final readonly class GoogleConfig
{
    private function __construct(
        public string $clientEmail,
        #[\SensitiveParameter] public string $privateKey,
        public string $adminSubject,
        public string $domain,
    ) {
    }

    /** @return self|null null when a value is missing or the JSON is not a service account key */
    public static function create(
        #[\SensitiveParameter] string $keyJson,
        string $adminSubject,
        string $domain,
    ): ?self {
        $key = json_decode($keyJson, true);
        $email = is_array($key) ? ($key['client_email'] ?? null) : null;
        $private = is_array($key) ? ($key['private_key'] ?? null) : null;
        if (!is_string($email) || !is_string($private) || $email === '' || $private === '') {
            return null;
        }
        if ($adminSubject === '' || $domain === '') {
            return null;
        }

        return new self($email, $private, $adminSubject, $domain);
    }
}
