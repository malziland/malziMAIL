<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Http\Response;
use Malzimail\Tests\WebTestCase;

final class ParticipantTest extends WebTestCase
{
    private const array PRIVATE_PATHS = ['/api/address/status', '/api/messages', '/api/message/1', '/api/export'];

    private string $token;

    private string $address;

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        $this->token = $this->startWorkshop();
        $this->cookies = [];
        $issued = self::data($this->call('/api/address', ['x' => '1'], self::access('', $this->token)));
        self::assertIsString($issued['address']);
        $this->address = $issued['address'];
    }

    public function testWorkshopLinkOpensTheAppAndDeadLinksTheStartPage(): void
    {
        $page = $this->call('/?t=' . $this->token);
        self::assertStringContainsString('id="step-main"', $page->body);
        self::assertStringContainsString('HttpOnly; Secure; SameSite=Lax', $page->cookies[0]);
        self::assertStringContainsString('id="step-main"', $this->call('/')->body);
        $this->cookies = [];
        self::assertStringNotContainsString('id="step-main"', $this->call('/?t=unbekannt')->body);
    }

    public function testAStoppedWorkshopShowsTheStartPage(): void
    {
        $this->services()->workshop()->stop();
        $page = $this->call('/?t=' . $this->token);
        self::assertStringContainsString('<title>malziMAIL', $page->body);
        self::assertStringNotContainsString('id="step-main"', $page->body);
        self::assertSame([], $page->cookies);
    }

    public function testTheDailyLimitIsNamed(): void
    {
        $this->database->execute('UPDATE workshops SET daily_gen_limit = 1');
        $refused = $this->call('/api/address', ['x' => '1'], self::access('', $this->token));
        self::assertSame(429, $refused->status);
        self::assertSame(['error' => 'bot_limit_reached', 'limit' => 1], self::data($refused));
    }

    public function testAMailArrivesWhileThePageIsPolling(): void
    {
        $this->clock->now += 10_000;
        $this->imap->mails = [9 => "To: {$this->address}\r\nFrom: s@y.test\r\nSubject: Code\r\n"
            . "Content-Type: text/html\r\n\r\n<p style=\"color:red\">1234</p><script>x()</script>"];
        $list = self::data($this->own('/api/messages'));
        self::assertIsArray($list['messages']);
        self::assertCount(1, $list['messages']);
        self::assertIsArray($list['messages'][0]);
        self::assertSame('Code', $list['messages'][0]['subject']);
        self::assertIsInt($list['messages'][0]['id']);
        $id = $list['messages'][0]['id'];
        self::assertSame([], $this->imap->mails);
        self::assertSame('s@y.test', self::data($this->own("/api/message/$id"))['from_addr']);

        $frame = $this->call($this->frameUrl($id));
        $policy = $frame->headers['content-security-policy'];
        // Word for word: every addition would give mails from strangers more rights.
        self::assertSame(
            "sandbox allow-popups allow-popups-to-escape-sandbox; default-src 'none'; style-src 'unsafe-inline'; "
            . "img-src data: blob:; font-src data:; frame-ancestors 'self';",
            $policy,
        );
        self::assertSame('SAMEORIGIN', $frame->headers['x-frame-options']);
        self::assertSame('no-referrer', $frame->headers['referrer-policy']);
        self::assertStringContainsString('color:red', $frame->body);

        $export = $this->own('/api/export');
        self::assertSame(1, self::data($export)['message_count']);
        self::assertStringStartsWith('attachment;', $export->headers['content-disposition']);
    }

    public function testMailboxesArePrivate(): void
    {
        $this->cookies = [];
        foreach (self::PRIVATE_PATHS as $path) {
            // Without the link nobody may find out which addresses exist: the password is part of the address.
            $unknown = $this->call($path, [], self::access('niemand@x.test', ''));
            self::assertSame(404, $unknown->status, $path);
            foreach (['', 'falsch'] as $link) {
                $refused = $this->call($path, [], self::access($this->address, $link));
                self::assertSame([404, $unknown->body], [$refused->status, $refused->body], $path . $link);
            }
            self::assertSame(400, $this->call($path)->status, $path);
        }
    }

    public function testAddressAndLinkAreNotTakenFromTheUrl(): void
    {
        foreach (self::PRIVATE_PATHS as $path) {
            self::assertSame(400, $this->call("$path?to={$this->address}&t={$this->token}")->status, $path);
        }
        self::assertSame(401, $this->call('/api/address?t=' . $this->token, ['x' => '1'])->status);
        $page = $this->adminPage();
        self::assertStringContainsString('src="data:image/svg+xml;base64,', $page);
        self::assertDoesNotMatchRegularExpression('~src="[^"]*' . $this->token . '~', $page);
    }

    public function testAFrameUrlNamesNobodyAndEndsAfterAMinute(): void
    {
        $id = $this->receiveHtml('<p>1234</p>');
        $url = $this->frameUrl($id);
        self::assertStringNotContainsString(explode('@', $this->address)[0], $url);
        self::assertStringNotContainsString($this->token, $url);
        self::assertNotSame($url, $this->frameUrl($id));
        $this->clock->now += 59_999;
        self::assertStringContainsString('1234', $this->call($url)->body);
        $changed = substr($url, 0, -1) . ($url[-1] === '0' ? '1' : '0');
        $this->clock->now += 1;
        foreach ([$url, $changed, '/api/frame/', '/api/frame/zz', "/api/message/$id/frame"] as $dead) {
            self::assertSame(404, $this->call($dead)->status, $dead);
        }
        self::assertSame($this->call($url)->body, $this->call($changed)->body);
    }

    public function testAFrameEndsWithTheWorkshop(): void
    {
        $url = $this->frameUrl($this->receiveHtml('<p>1234</p>'));
        self::assertSame(200, $this->call($url)->status);
        $this->services()->addresses->retireActive($this->clock->now);
        self::assertSame(404, $this->call($url)->status);
    }

    public function testAMailCannotTellThatItWasOpened(): void
    {
        $id = $this->receiveHtml('<style>p{color:red}</style><LINK rel=preconnect href="//evil.test"><p>1234</p>');
        $frame = $this->call($this->frameUrl($id));
        self::assertStringContainsString('<style>p{color:red}</style>', $frame->body);
        self::assertStringNotContainsString('evil.test', $frame->body);
        self::assertSame('off', $frame->headers['x-dns-prefetch-control']);
    }

    public function testThePageGetsTheTimeFromTheServer(): void
    {
        foreach (['/api/address/status', '/api/messages'] as $path) {
            self::assertSame($this->clock->now, self::data($this->own($path))['now'], $path);
        }
        $issued = self::data($this->call('/api/address', ['x' => '1'], self::access('', $this->token)));
        self::assertSame($this->clock->now, $issued['now']);
    }

    public function testTheLinkCookieLastsAsLongAsAnAddress(): void
    {
        $issued = $this->call('/api/address', ['x' => '1'], self::access('', $this->token));
        foreach ([$this->call('/?t=' . $this->token), $this->call('/'), $issued] as $response) {
            self::assertStringStartsWith("mzm_t={$this->token}; Path=/; Max-Age=172800;", $response->cookies[0]);
        }
    }

    public function testExpiryIsExact(): void
    {
        $this->clock->now += 48 * 3_600_000 - 1;
        self::assertTrue(self::data($this->own('/api/address/status'))['active']);
        self::assertSame(200, $this->own('/api/messages')->status);
        $this->clock->now += 1;
        self::assertSame('expired', self::data($this->own('/api/messages'))['error']);
        self::assertSame(410, $this->own('/api/export')->status);
    }

    public function testAMailServerOutageKeepsTheInboxReadable(): void
    {
        $this->clock->now += 10_000;
        $this->imap->isDown = true;
        self::assertSame(200, $this->quietly(fn () => $this->own('/api/messages'))->status);
        self::assertTrue($this->services()->mailSync()->hasFailed());
        $this->clock->now += 10_000;
        $this->imap->isDown = false;
        $this->own('/api/messages');
        self::assertFalse($this->services()->mailSync()->hasFailed());
    }

    public function testCleanupDeletesExpiredAccountsWithoutAnyVisitor(): void
    {
        self::assertSame(1, $this->services()->addresses->countGoogle());
        $this->clock->now += 48 * 3_600_000 + 1;
        self::assertSame('ok', $this->call('/cron')->body);
        self::assertSame(0, $this->services()->addresses->countGoogle());
        self::assertSame('DELETE', $this->http->calls[count($this->http->calls) - 1][0]);
    }

    public function testQrCodeAndUnknownRoutes(): void
    {
        preg_match('~src="data:image/svg\+xml;base64,([^"]+)"~', $this->adminPage(), $picture);
        self::assertStringContainsString('<svg', (string) base64_decode($picture[1] ?? '', true));
        self::assertSame(404, $this->call('/api/unbekannt')->status);
        self::assertSame(404, $this->call('/storage/config.php')->status);
        self::assertSame(401, $this->call('/api/address', ['x' => '1'])->status);
    }

    private function own(string $path): Response
    {
        return $this->call($path, [], self::access($this->address, strtoupper($this->token)));
    }

    private function receiveHtml(string $html): int
    {
        $this->clock->now += 10_000;
        $this->imap->mails = [9 => "To: {$this->address}\r\nContent-Type: text/html\r\n\r\n$html"];
        $list = self::data($this->own('/api/messages'))['messages'];
        self::assertIsArray($list);
        self::assertIsArray($list[0]);
        self::assertIsInt($list[0]['id']);

        return $list[0]['id'];
    }

    private function frameUrl(int $id): string
    {
        $url = self::data($this->own("/api/message/$id"))['frame'];
        self::assertIsString($url);

        return $url;
    }
}
