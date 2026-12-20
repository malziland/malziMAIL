<?php

declare(strict_types=1);

namespace Malzimail\Google;

use Malzimail\Http\HttpClient;
use Malzimail\Http\HttpFailure;
use Malzimail\Http\HttpResult;
use Malzimail\Support\Clock;

/** Sends authorized requests as the Google admin. Waits a little when Google asks to slow down. */
final class GoogleApi
{
    public const string TOKEN = 'google_token_failed';

    private const string TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const string SCOPE = 'https://www.googleapis.com/auth/admin.directory.user';

    /** Pauses before the second, third and fourth try, plus a random part so that not all come back at once. */
    private const array PAUSES_MS = [1_000, 2_000, 4_000];
    private const int RANDOM_MS = 500;

    /** For all pauses of one page request together. */
    private const int PAUSE_BUDGET_MS = 10_000;

    /** No further try of a request after this time, when Google is not only busy but slow as well. */
    private const int REPEAT_BUDGET_MS = 15_000;

    /** True when the last request was repeated although an earlier try may have worked. */
    public private(set) bool $isRepeated = false;

    private ?string $token = null;

    private int $pausedMs = 0;

    public function __construct(
        private readonly GoogleConfig $config,
        private readonly HttpClient $http,
        private readonly Clock $clock,
    ) {
    }

    /** Gets the access token. Every failure here means: nothing has been changed at Google. */
    public function signIn(): void
    {
        if ($this->token !== null) {
            return;
        }
        $body = http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $this->signedAssertion(),
        ]);
        try {
            $result = $this->patiently(fn (): HttpResult => $this->http->send(
                'POST',
                self::TOKEN_URL,
                ['Content-Type: application/x-www-form-urlencoded'],
                $body,
            ));
        } catch (HttpFailure) {
            throw new GoogleFailure(self::TOKEN);
        }
        $token = $result->json()['access_token'] ?? null;
        if (!$result->isSuccess() || !is_string($token)) {
            throw new GoogleFailure(self::TOKEN, $result->status, $result->body);
        }
        $this->token = $token;
    }

    /**
     * @param bool $repeatsBusy also repeats after "503", which Google sends instead of "too fast" for new accounts
     * @throws HttpFailure when the answer was lost
     */
    public function send(string $method, string $url, string $body = '', bool $repeatsBusy = false): HttpResult
    {
        $this->signIn();
        $headers = ['Authorization: Bearer ' . $this->token];
        if ($body !== '') {
            $headers[] = 'Content-Type: application/json';
        }

        return $this->patiently(fn (): HttpResult => $this->http->send($method, $url, $headers, $body), $repeatsBusy);
    }

    /**
     * Repeats what Google has refused because of the speed.
     *
     * @param callable(): HttpResult $request
     */
    private function patiently(callable $request, bool $repeatsBusy = false): HttpResult
    {
        $this->isRepeated = false;
        $begun = $this->clock->nowMs();
        $result = $request();
        foreach (self::PAUSES_MS as $pause) {
            $pause += random_int(0, self::RANDOM_MS);
            $isOver = $this->pausedMs + $pause > self::PAUSE_BUDGET_MS
                || $this->clock->nowMs() + $pause - $begun > self::REPEAT_BUDGET_MS;
            $isBusy = $repeatsBusy && $result->status === 503;
            if ($isOver || (!$isBusy && !GoogleFailure::isTooFast($result->status, $result->body))) {
                break;
            }
            $this->isRepeated = $this->isRepeated || $isBusy;
            $this->clock->pause($pause);
            $this->pausedMs += $pause;
            $result = $request();
        }

        return $result;
    }

    private function signedAssertion(): string
    {
        $now = intdiv($this->clock->nowMs(), 1000);
        $input = self::encode(['alg' => 'RS256', 'typ' => 'JWT']) . '.' . self::encode([
            'iss' => $this->config->clientEmail,
            'sub' => $this->config->adminSubject,
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ]);
        $key = openssl_pkey_get_private($this->config->privateKey);
        $signature = null;
        $signed = $key !== false && openssl_sign($input, $signature, $key, OPENSSL_ALGO_SHA256);
        if (!$signed || !is_string($signature)) {
            throw new GoogleFailure('google_key_invalid');
        }

        return $input . '.' . self::base64Url($signature);
    }

    /** @param array<string, int|string> $data */
    private static function encode(array $data): string
    {
        return self::base64Url(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    private static function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
