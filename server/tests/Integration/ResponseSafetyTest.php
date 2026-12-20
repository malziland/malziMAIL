<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Tests\WebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Rules for every request and answer, no matter which page it is about. */
final class ResponseSafetyTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
    }

    #[DataProvider('foreignSources')]
    public function testOnlyTheOwnSiteMayWrite(string $source): void
    {
        foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $header) {
            $answer = $this->call('/admin', ['action' => 'activate'], [$header => $source]);
            self::assertSame(403, $answer->status, $header);
        }
        self::assertSame('', $this->services()->settings->get('default_workshop_token'));
        $this->call('/admin', ['action' => 'activate'], ['HTTP_ORIGIN' => 'https://x.test']);
        self::assertNotSame('', $this->services()->settings->get('default_workshop_token'));
    }

    /** @return iterable<string, array{string}> */
    public static function foreignSources(): iterable
    {
        yield 'hidden by the browser' => ['null'];
        yield 'not an address' => ['x.test'];
        yield 'another site' => ['https://evil.test'];
        yield 'without encryption' => ['http://x.test'];
        yield 'another port' => ['https://x.test:8443'];
        yield 'a name that starts the same' => ['https://x.test.evil.test'];
    }

    public function testEveryAnswerCarriesTheProtectiveHeaders(): void
    {
        foreach (['/', '/admin', '/impressum', '/api/messages', '/gibt-es-nicht'] as $path) {
            $headers = $this->call($path)->headers;
            self::assertSame('max-age=31536000; includeSubDomains', $headers['strict-transport-security'], $path);
            self::assertSame('nosniff', $headers['x-content-type-options'], $path);
            self::assertSame('DENY', $headers['x-frame-options'], $path);
            self::assertSame('no-store', $headers['cache-control'], $path);
            self::assertSame('strict-origin-when-cross-origin', $headers['referrer-policy'], $path);
        }
    }

    public function testNoOtherSiteCanShowOurPagesInAFrame(): void
    {
        foreach (['/', '/admin', '/impressum', '/?t=' . $this->startWorkshop()] as $path) {
            $policy = $this->call($path)->headers['content-security-policy'];
            self::assertStringContainsString("frame-ancestors 'none';", $policy, $path);
        }
    }

    public function testInternalErrorsStayInternal(): void
    {
        $link = self::access('', $this->startWorkshop());
        $this->database->execute('RENAME TABLE addresses TO addresses_away');
        try {
            $api = $this->quietly(fn () => $this->call('/api/address', ['x' => '1'], $link));
            $page = $this->quietly(fn () => $this->call('/admin'));
        } finally {
            $this->database->execute('RENAME TABLE addresses_away TO addresses');
        }
        self::assertSame([500, '{"error":"internal"}'], [$api->status, $api->body]);
        self::assertSame(500, $page->status);
        self::assertStringContainsString('Störung', $page->body);
        self::assertStringNotContainsString('SQLSTATE', $page->body);
    }
}
