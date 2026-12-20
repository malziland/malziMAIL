<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Tests\WebTestCase;

/** Login cookie and the brake against password guessing. */
final class LoginTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
    }

    public function testGuessingIsSlowedDownPerNetwork(): void
    {
        $this->cookies = [];
        $this->useUpAttempts([]);
        $other = ['REMOTE_ADDR' => '192.0.2.8'];
        self::assertSame(303, $this->logIn($other));
        $this->cookies = [];
        $this->clock->now += 59_999;
        self::assertSame(429, $this->logIn([]));
        $this->clock->now += 1;
        self::assertSame(303, $this->logIn([]));
    }

    public function testAClaimedAddressDoesNotHelp(): void
    {
        $this->cookies = [];
        $answers = [];
        for ($i = 0; $i < 12; $i++) {
            $names = ['X_FORWARDED_FOR', 'CLIENT_IP', 'X_REAL_IP', 'CF_CONNECTING_IP', 'TRUE_CLIENT_IP'];
            $claim = ['HTTP_FORWARDED' => "for=198.51.100.$i"];
            foreach ($names as $name) {
                $claim["HTTP_$name"] = "198.51.100.$i";
            }
            $answers[] = $this->call('/admin', ['password' => 'falsch'], $claim)->status;
        }
        self::assertSame([...array_fill(0, 8, 401), ...array_fill(0, 4, 429)], $answers);
    }

    public function testChangingTheAddressInsideOneIpv6NetworkDoesNotHelp(): void
    {
        $this->cookies = [];
        $this->useUpAttempts(['REMOTE_ADDR' => '2001:db8:1:2::1']);
        self::assertSame(429, $this->logIn(['REMOTE_ADDR' => '2001:db8:1:2:ffff::9']));
        self::assertSame(303, $this->logIn(['REMOTE_ADDR' => '2001:db8:1:3::1']));
    }

    public function testAnIpv4AddressCountsTheSameInBothSpellings(): void
    {
        $this->cookies = [];
        $this->useUpAttempts(['REMOTE_ADDR' => '::ffff:192.0.2.7']);
        self::assertSame(429, $this->logIn(['REMOTE_ADDR' => '192.0.2.7']));
        self::assertSame(303, $this->logIn(['REMOTE_ADDR' => '::ffff:192.0.2.8']));
    }

    public function testSimultaneousAttemptsCannotSlipThrough(): void
    {
        $start = (string) (microtime(true) + 1.5);
        $runs = [];
        for ($i = 0; $i < 24; $i++) {
            $command = [PHP_BINARY, dirname(__DIR__) . '/login-attempt.php', $this->storage, $start];
            $run = proc_open($command, [1 => ['pipe', 'w']], $pipes);
            self::assertNotFalse($run);
            $runs[] = [$run, $pipes[1]];
        }
        $answers = [];
        foreach ($runs as [$run, $output]) {
            $answers[] = (string) stream_get_contents($output);
            proc_close($run);
        }
        $count = array_count_values($answers);
        ksort($count);
        self::assertSame([401 => 8, 429 => 16], $count);
    }

    public function testNobodyInTheSameNetworkCanLockOutAKnownBrowser(): void
    {
        $this->call('/admin/logout', ['x' => '1']);
        $admin = $this->cookies;
        $this->cookies = [];
        $this->useUpAttempts([]);
        $this->cookies = ['mzm_known' => 'abc.' . str_repeat('0', 64)];
        self::assertSame(429, $this->logIn([]));
        $this->cookies = $admin;
        self::assertSame(303, $this->logIn([]));
    }

    public function testANewPasswordForgetsTheKnownBrowsers(): void
    {
        $old = ['mzm_known' => $this->cookies['mzm_known']];
        $new = ['current' => self::PASSWORD, 'password' => 'ein neues passwort', 'password2' => 'ein neues passwort'];
        self::assertSame(303, $this->call('/admin/password', $new)->status);
        $this->cookies = [];
        for ($i = 0; $i < 8; $i++) {
            $this->call('/admin', ['password' => 'falsch']);
        }
        $this->cookies = $old;
        self::assertSame(429, $this->call('/admin', ['password' => 'ein neues passwort'])->status);
    }

    public function testTheLoginPageNamesItsFieldAndItsError(): void
    {
        $this->cookies = [];
        $page = $this->call('/admin')->body;
        self::assertStringContainsString('<label class="field-label" for="password">', $page);
        self::assertStringContainsString('<input type="password" id="password"', $page);
        self::assertStringNotContainsString('role="alert"', $page);
        $refused = $this->call('/admin', ['password' => 'falsch'])->body;
        self::assertStringContainsString('<p class="form-error" id="login-error" role="alert">', $refused);
    }

    public function testAKnownBrowserIsSlowedDownAsWell(): void
    {
        $this->call('/admin/logout', ['x' => '1']);
        $this->useUpAttempts([]);
        self::assertSame(429, $this->logIn(['REMOTE_ADDR' => '192.0.2.99']));
    }

    public function testTheCurrentPasswordCannotBeGuessedEither(): void
    {
        $new = ['current' => 'falsch', 'password' => 'ein neues passwort', 'password2' => 'ein neues passwort'];
        for ($i = 0; $i < 8; $i++) {
            self::assertStringContainsString('Passwort falsch', $this->call('/admin/password', $new)->body);
        }
        $locked = $this->call('/admin/password', [...$new, 'current' => self::PASSWORD]);
        self::assertStringContainsString('Zu viele Fehlversuche', $locked->body);
        self::assertStringContainsString('System-Check', $this->call('/admin')->body);
    }

    public function testALoginEndsAfterThirtyDays(): void
    {
        $this->clock->now += 30 * 86_400_000 - 1;
        self::assertStringContainsString('System-Check', $this->call('/admin')->body);
        $this->clock->now += 1;
        self::assertStringContainsString('Anmelden', $this->call('/admin')->body);
    }

    public function testTheEndOfALoginCannotBeMovedInTheCookie(): void
    {
        [$until, $signature] = explode('.', $this->cookies['mzm_admin']);
        $this->cookies['mzm_admin'] = ((int) $until + 1) . '.' . $signature;
        self::assertStringContainsString('Anmelden', $this->call('/admin')->body);
    }

    public function testLoggingOutEndsEveryLogin(): void
    {
        $copy = $this->cookies;
        $this->cookies = [];
        $this->call('/admin/logout', ['x' => '1']);
        $this->cookies = $copy;
        self::assertStringContainsString('System-Check', $this->call('/admin')->body, 'A stranger ended the login');
        $this->call('/admin/logout', ['x' => '1']);
        $this->cookies = $copy;
        self::assertStringContainsString('Anmelden', $this->call('/admin')->body);
    }

    public function testALinkCannotLogOut(): void
    {
        $this->call('/admin/logout');
        self::assertStringContainsString('System-Check', $this->call('/admin')->body);
        $foreign = ['HTTP_ORIGIN' => 'https://evil.test'];
        self::assertSame(403, $this->call('/admin/logout', ['x' => '1'], $foreign)->status);
        $page = $this->call('/admin')->body;
        self::assertStringContainsString('<form method="POST" action="/admin/logout"', $page);
    }

    /** @param array<string, string> $server */
    private function useUpAttempts(array $server): void
    {
        for ($i = 0; $i < 8; $i++) {
            self::assertSame(401, $this->call('/admin', ['password' => 'falsch'], $server)->status);
        }
        self::assertSame(429, $this->logIn($server));
    }

    /** @param array<string, string> $server */
    private function logIn(array $server): int
    {
        return $this->call('/admin', ['password' => self::PASSWORD], $server)->status;
    }
}
