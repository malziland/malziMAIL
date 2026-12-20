<?php

declare(strict_types=1);

namespace Malzimail\Admin;

use Malzimail\App\Services;
use Malzimail\Http\Request;
use Malzimail\Http\Response;
use Malzimail\Security\PasswordHasher;

/**
 * Admin password and login cookie ("<valid until>.<signature>"). The signature covers the
 * end, the password and the generation, which changes with every logout.
 */
final readonly class AdminSession
{
    public const int MIN_LENGTH = 10;

    private const string COOKIE = 'mzm_admin';
    private const int COOKIE_SECONDS = 2_592_000;
    private const string GENERATION = 'admin_session_generation';

    public function __construct(private Services $services)
    {
    }

    public function hasPassword(): bool
    {
        return $this->hash() !== '';
    }

    public function isLoggedIn(Request $request): bool
    {
        $parts = explode('.', $request->cookie(self::COOKIE));

        return count($parts) === 2
            && $this->hasPassword()
            && hash_equals($this->signature($parts[0]), $parts[1])
            && (int) $parts[0] > $this->services->clock->nowMs();
    }

    public function logIn(Response $response): Response
    {
        $until = (string) ($this->services->clock->nowMs() + self::COOKIE_SECONDS * 1000);

        return $response->withCookie(self::COOKIE, $until . '.' . $this->signature($until), self::COOKIE_SECONDS);
    }

    /** Ends every login, also in other browsers and in copies of the cookie. */
    public function logOut(Response $response): Response
    {
        $this->services->settings->set(self::GENERATION, bin2hex(random_bytes(16)));

        return $response->withCookie(self::COOKIE, '', 0);
    }

    public function verify(#[\SensitiveParameter] string $password): bool
    {
        return (new PasswordHasher())->verify($password, $this->hash());
    }

    /** @return string|null problem to show, null when the password was saved */
    public function change(#[\SensitiveParameter] string $password, #[\SensitiveParameter] string $repeated): ?string
    {
        if (mb_strlen($password) < self::MIN_LENGTH) {
            return 'Das Passwort ist zu kurz. Es braucht mindestens ' . self::MIN_LENGTH . ' Zeichen.';
        }
        if ($password !== $repeated) {
            return 'Die Passwörter stimmen nicht überein.';
        }
        $this->services->settings->set('admin_password_hash', (new PasswordHasher())->hash($password));

        return null;
    }

    private function hash(): string
    {
        return $this->services->settings->get('admin_password_hash');
    }

    private function signature(string $until): string
    {
        $generation = $this->services->settings->get(self::GENERATION);

        return $this->services->signature('admin', $until . ':' . $generation . ':' . $this->hash());
    }
}
