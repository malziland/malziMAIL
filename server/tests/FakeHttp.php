<?php

declare(strict_types=1);

namespace Malzimail\Tests;

use Malzimail\Http\HttpClient;
use Malzimail\Http\HttpFailure;
use Malzimail\Http\HttpResult;

/** Stands in for Google. Status 0 simulates a lost connection. */
final class FakeHttp implements HttpClient
{
    /** @var list<array{string, string, string}> method, URL, body */
    public array $calls = [];

    /** @var \Closure(string): void|null runs during every call to Google, before the answer */
    public ?\Closure $onCall = null;

    /** @var \Closure(): void|null runs during every request for an access token */
    public ?\Closure $onToken = null;

    /** @param array<string, list<HttpResult>> $answers per method; the last one repeats */
    public function __construct(private array $answers = [], private readonly int $tokenStatus = 200)
    {
    }

    /** An answer that depends on the request; to be used in onCall. */
    public function answer(string $method, HttpResult $result): void
    {
        $this->answers[$method] = [$result];
    }

    public function send(string $method, string $url, array $headers, string $body = ''): HttpResult
    {
        if ($url === 'https://oauth2.googleapis.com/token') {
            if ($this->onToken !== null) {
                ($this->onToken)();
            }
            if ($this->tokenStatus === 0) {
                throw new HttpFailure('lost');
            }
            return new HttpResult($this->tokenStatus, '{"access_token":"tok"}');
        }
        $this->calls[] = [$method, $url, $body];
        if ($this->onCall !== null) {
            ($this->onCall)($method);
        }
        $queue = $this->answers[$method] ?? [new HttpResult($method === 'DELETE' ? 204 : 200, '{}')];
        $answer = $queue[0];
        if (count($queue) > 1) {
            $this->answers[$method] = array_slice($queue, 1);
        }
        if ($answer->status === 0) {
            throw new HttpFailure('lost');
        }

        return $answer;
    }
}
