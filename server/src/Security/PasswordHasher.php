<?php

declare(strict_types=1);

namespace Malzimail\Security;

/** Argon2id with the OWASP minimum parameters (19 MiB, 2 iterations, 1 lane). */
final class PasswordHasher
{
    private const array OPTIONS = ['memory_cost' => 19_456, 'time_cost' => 2, 'threads' => 1];

    public function hash(#[\SensitiveParameter] string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID, self::OPTIONS);
    }

    public function verify(#[\SensitiveParameter] string $password, string $hash): bool
    {
        return $password !== '' && password_verify($password, $hash);
    }
}
