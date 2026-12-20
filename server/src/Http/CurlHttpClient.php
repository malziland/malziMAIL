<?php

declare(strict_types=1);

namespace Malzimail\Http;

/** HTTPS only, certificate checks stay at the secure curl defaults, no redirects. */
final class CurlHttpClient implements HttpClient
{
    public function send(string $method, string $url, array $headers, string $body = ''): HttpResult
    {
        if ($method === '' || $url === '') {
            throw new HttpFailure('Method and URL are required.');
        }
        $handle = curl_init();
        curl_setopt_array($handle, [
            CURLOPT_URL => $url,
            CURLOPT_PROTOCOLS_STR => 'https',
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
        ]);
        if ($body !== '') {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }
        $response = curl_exec($handle);
        if (!is_string($response)) {
            throw new HttpFailure('Request failed: ' . curl_error($handle));
        }

        return new HttpResult(curl_getinfo($handle, CURLINFO_RESPONSE_CODE), $response);
    }
}
