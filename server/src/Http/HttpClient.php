<?php

declare(strict_types=1);

namespace Malzimail\Http;

interface HttpClient
{
    /**
     * @param list<string> $headers
     * @throws HttpFailure when no HTTP response was received
     */
    public function send(string $method, string $url, array $headers, string $body = ''): HttpResult;
}
