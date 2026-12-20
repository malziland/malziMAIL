<?php

declare(strict_types=1);

namespace Malzimail\Admin;

use Malzimail\App\Services;
use Malzimail\Http\Request;
use Malzimail\Http\Response;

/**
 * Brake against password guessing: 8 attempts, then a minute of rest. A browser that has
 * logged in before has its own counter, so nobody in the same network can lock it out.
 */
final readonly class LoginGuard
{
    private const string COOKIE = 'mzm_known';
    private const int COOKIE_SECONDS = 31_536_000;
    private const int MAX_ATTEMPTS = 8;
    private const int COOLDOWN_MS = 60_000;

    public function __construct(private Services $services)
    {
    }

    /**
     * Counts the attempt before the password is checked, in a single statement: requests
     * that arrive at the same moment cannot share an attempt.
     */
    public function admits(Request $request): bool
    {
        return $this->services->settings->countUp(
            $this->counter($request),
            self::MAX_ATTEMPTS,
            self::COOLDOWN_MS,
        );
    }

    /** After the right password: forgets the attempts and knows this browser from now on. */
    public function welcome(Request $request, Response $response): Response
    {
        $this->services->settings->delete($this->counter($request));
        $known = $this->knownBrowser($request);
        $id = $known !== '' ? $known : bin2hex(random_bytes(16));

        return $response->withCookie(self::COOKIE, $id . '.' . $this->signature($id), self::COOKIE_SECONDS);
    }

    private function counter(Request $request): string
    {
        $known = $this->knownBrowser($request);

        return 'loginguard:' . ($known !== '' ? 'browser:' . $known : 'network:' . self::network($request->ip()));
    }

    /** A single IPv6 connection owns a whole /64 network, so all its addresses count as one. */
    private static function network(string $ip): string
    {
        $bytes = filter_var($ip, FILTER_VALIDATE_IP) === false ? false : inet_pton($ip);
        if ($bytes === false) {
            return 'unknown';
        }
        if (strlen($bytes) === 4) {
            return bin2hex($bytes);
        }
        $isMappedIpv4 = str_starts_with($bytes, str_repeat("\0", 10) . "\xff\xff");

        return bin2hex($isMappedIpv4 ? substr($bytes, 12) : substr($bytes, 0, 8));
    }

    /** @return string '' when this browser has never logged in with the current password */
    private function knownBrowser(Request $request): string
    {
        $parts = explode('.', $request->cookie(self::COOKIE));

        return count($parts) === 2 && hash_equals($this->signature($parts[0]), $parts[1]) ? $parts[0] : '';
    }

    private function signature(string $id): string
    {
        $hash = $this->services->settings->get('admin_password_hash');

        return $this->services->signature('known-browser', $id . ':' . $hash);
    }
}
