<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Http\HttpResult;
use Malzimail\Http\SecurityHeaders;
use Malzimail\Tests\FakeHttp;
use Malzimail\Tests\WebTestCase;

final class AdminTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
    }

    public function testLoginLogoutAndProtection(): void
    {
        self::assertStringContainsString('System-Check', $this->call('/admin')->body);
        $this->call('/admin/logout', ['x' => '1']);
        self::assertStringContainsString('Anmelden', $this->call('/admin')->body);
        self::assertStringContainsString('Anmelden', $this->call('/admin?fragment=google-count')->body);
        self::assertSame(403, $this->call('/admin', ['action' => 'stop'])->status);
        self::assertSame(401, $this->call('/admin', ['password' => 'falsch'])->status);
        self::assertSame(303, $this->call('/admin', ['password' => self::PASSWORD])->status);
        self::assertStringContainsString('System-Check', $this->call('/admin')->body);
        self::assertSame(0, $this->database->number("SELECT COUNT(*) FROM settings WHERE name LIKE 'loginguard:%'"));
    }

    public function testForeignSitesCannotTriggerActions(): void
    {
        $foreign = ['HTTP_ORIGIN' => 'https://evil.test'];
        self::assertSame(403, $this->call('/admin', ['action' => 'activate'], $foreign)->status);
        self::assertSame('', $this->services()->settings->get('default_workshop_token'));
        $own = ['HTTP_ORIGIN' => 'https://x.test'];
        self::assertSame(303, $this->call('/admin', ['action' => 'activate'], $own)->status);
    }

    public function testChangingThePasswordEndsOtherSessions(): void
    {
        $old = $this->cookies;
        $new = ['current' => self::PASSWORD, 'password' => 'ein neues passwort', 'password2' => 'ein neues passwort'];
        self::assertSame(400, $this->call('/admin/password', [...$new, 'current' => 'falsch'])->status);
        self::assertSame(303, $this->call('/admin/password', $new)->status);
        self::assertStringContainsString('System-Check', $this->call('/admin')->body);
        $this->cookies = $old;
        self::assertStringContainsString('Anmelden', $this->call('/admin')->body);
    }

    public function testEveryNewWorkshopGetsANewLink(): void
    {
        $first = $this->startWorkshop();
        $this->call('/admin', ['action' => 'stop']);
        $second = $this->startWorkshop();
        self::assertNotSame($first, $second);
        $page = $this->call('/admin')->body;
        self::assertStringContainsString('https://x.test/?t=' . $second, $page);
        self::assertStringContainsString('Workshop läuft', $page);
        self::assertFalse($this->services()->workshops->find($first)?->isRunning($this->clock->now));
    }

    public function testStopDeletesEverythingAndParticipantsNotice(): void
    {
        $token = $this->startWorkshop();
        $address = $this->issue($token);
        $result = self::data($this->call('/admin', ['action' => 'stop']));
        self::assertSame([true, 1, 0, 1], [$result['ok'], $result['deleted'], $result['failed'], $result['reset']]);
        self::assertSame(0, $this->services()->addresses->countGoogle());
        $poll = $this->call('/api/messages', [], self::access($address, $token));
        self::assertSame(410, $poll->status);
        self::assertSame('reset', self::data($poll)['error']);
        self::assertStringContainsString('Kein Workshop aktiv', $this->call('/admin')->body);
    }

    public function testStopWorksWithoutGoogleAndIsFinishedLater(): void
    {
        $token = $this->startWorkshop();
        $this->issue($token);
        $this->http = new FakeHttp([], 500);
        $result = self::data($this->quietly(fn () => $this->call('/admin', ['action' => 'stop'])));
        self::assertTrue($result['googleError']);
        self::assertFalse($this->services()->workshops->find($token)?->isRunning($this->clock->now));
        self::assertSame(1, $this->services()->addresses->countGoogle());
        $this->http = new FakeHttp();
        $this->clock->now += 600_001;
        $this->call('/cron');
        self::assertSame(0, $this->services()->addresses->countGoogle());
    }

    public function testLiveStatusMatchesTheContractOfAdminJs(): void
    {
        $this->issue($this->startWorkshop());
        $status = self::data($this->call('/admin?fragment=google-count'));
        self::assertSame([1, 50, 49], [$status['active'], $status['limit'], $status['free']]);
        $this->services()->settings->set('google_account_limit', '1');
        $this->issue($this->services()->settings->get('default_workshop_token'));
        self::assertSame(0, self::data($this->call('/admin?fragment=google-count'))['free']);
        self::assertIsArray($status['sc']);
        self::assertSame(['mail', 'google', 'encryption', 'cleanup'], array_keys($status['sc']));
    }

    public function testAMailProblemIsNotBlamedOnThePassword(): void
    {
        $this->imap->isDown = true;
        $this->clock->now += 10_000;
        $this->quietly(fn () => $this->services()->mailSync()->run());
        $page = $this->call('/admin')->body;
        self::assertStringContainsString('<strong>Beim Mail-Empfang gibt es ein Problem.</strong> '
            . 'Was zu tun ist, steht unten im System-Check.', $page);
        self::assertStringNotContainsString('Prüfe dort das Passwort', $page);
    }

    public function testLegalPagesShowOnlyTheOperatorAndAreEscaped(): void
    {
        foreach (['/impressum', '/datenschutz', '/nutzungsbedingungen'] as $path) {
            $page = $this->call($path)->body;
            self::assertStringContainsString('Kurs&lt;post&gt;', $page);
            self::assertStringNotContainsString('Kurs<post>', $page);
            self::assertStringContainsString('powered by malziland', $page);
        }
        $imprint = $this->call('/impressum')->body;
        self::assertStringContainsString('Inhaber: Maria Muster', $imprint);
        self::assertStringContainsString('<dt>UID</dt><dd>ATU1</dd>', $imprint);
        self::assertStringContainsString('Weg 1, 4020 Linz, Österreich', $imprint);
        self::assertStringContainsString('Beispielhoster', $this->call('/datenschutz')->body);
    }

    public function testLongLegalPagesHaveAClickableOverview(): void
    {
        foreach (['/datenschutz', '/nutzungsbedingungen'] as $path) {
            $page = $this->call($path)->body;
            preg_match_all('~<a href="#(abschnitt-\d+)">([^<]+)</a>~', $page, $links, PREG_SET_ORDER);
            self::assertCount(substr_count($page, '<h2'), $links);
            self::assertGreaterThan(5, count($links));
            foreach ($links as [, $anchor, $heading]) {
                self::assertStringContainsString("<h2 id=\"$anchor\">$heading</h2>", $page);
            }
        }
        self::assertStringNotContainsString('legal-toc', $this->call('/impressum')->body);
    }

    public function testStrictPolicyMatchesTheOnlyInlineScript(): void
    {
        foreach (['/', '/admin', '/impressum', '/?t=' . $this->startWorkshop()] as $path) {
            $response = $this->call($path);
            self::assertStringNotContainsString('unsafe-inline', $response->headers['content-security-policy']);
            self::assertSame('DENY', $response->headers['x-frame-options']);
            self::assertSame(1, preg_match_all('#<script>(.*?)</script>#s', $response->body, $scripts), $path);
            $hash = 'sha256-' . base64_encode(hash('sha256', $scripts[1][0], true));
            self::assertSame(SecurityHeaders::THEME_INIT_HASH, $hash, $path);
            self::assertDoesNotMatchRegularExpression('/\s(style|on[a-z]+)="/', $response->body, $path);
        }
    }

    private function issue(string $token): string
    {
        $address = self::data($this->call('/api/address', ['x' => '1'], self::access('', $token)))['address'];
        self::assertIsString($address);

        return $address;
    }
}
