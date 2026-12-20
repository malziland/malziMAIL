<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Google\AccountRegistry;
use Malzimail\Http\HttpResult;
use Malzimail\Http\Response;
use Malzimail\Tests\FakeHttp;
use Malzimail\Tests\WebTestCase;

/** No Google account may be left behind, and none of somebody else may be deleted. */
final class GoogleLifecycleTest extends WebTestCase
{
    private const string TOO_FAST = '{"error":{"errors":[{"reason":"rateLimitExceeded"}],"message":"Rate Limit"}}';

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        $this->token = $this->startWorkshop();
    }

    public function testTheLoginIsStoredBeforeGoogleIsAsked(): void
    {
        $known = null;
        $this->http->onCall = function () use (&$known): void {
            $known = $this->open();
        };
        self::assertSame(200, $this->participant()->status);
        self::assertSame(1, $known);
    }

    public function testAnUnclearAnswerKeepsTheAddressAndTheAccountIsRemoved(): void
    {
        foreach ([0, 503] as $status) {
            $this->http = new FakeHttp(['POST' => [new HttpResult($status, '')]]);
            $issued = self::data($this->quietly($this->participant(...)));
            self::assertIsString($issued['address']);
            self::assertSame('error', $issued['google_status']);
            self::assertSame(1, $this->open());
            $this->assertAddressWorks($issued['address']);

            // Not visible yet: that does not prove anything.
            $this->http = new FakeHttp(['GET' => [new HttpResult(404, '')]]);
            $this->clock->now += 600_001;
            $this->call('/cron');
            self::assertSame(1, $this->open());

            $this->http = new FakeHttp(['GET' => [$this->account($issued['address'], $this->clock->now - 600_000)]]);
            $this->clock->now += 600_001;
            $this->call('/cron');
            self::assertSame(['GET', 'DELETE'], array_column($this->http->calls, 0));
            self::assertSame(0, $this->open());
            $this->assertAddressWorks($issued['address']);
        }
    }

    public function testAnAccountThatNeverAppearsIsForgottenAfterAnHour(): void
    {
        $this->http = new FakeHttp(['POST' => [new HttpResult(0, '')], 'GET' => [new HttpResult(404, '')]]);
        $this->quietly($this->participant(...));
        $this->clock->now += 3_599_999;
        $this->call('/cron');
        self::assertSame(1, $this->open());
        $this->clock->now += 600_001;
        $this->quietly(fn () => $this->call('/cron'));
        self::assertSame(0, $this->open());
        self::assertNotContains('DELETE', array_column($this->http->calls, 0));
    }

    public function testAnOlderAccountWithTheSameNameIsNeverDeleted(): void
    {
        $this->http = new FakeHttp(['POST' => [new HttpResult(409, '{}'), new HttpResult(200, '{}')]]);
        self::assertArrayHasKey('google', self::data($this->participant()));
        self::assertSame(['POST', 'POST'], array_column($this->http->calls, 0));
        self::assertSame(1, $this->open());

        $this->http = new FakeHttp(['POST' => [new HttpResult(0, '')]]);
        $address = self::data($this->quietly($this->participant(...)))['address'];
        self::assertIsString($address);
        $this->http = new FakeHttp(['GET' => [$this->account($address, $this->clock->now - 86_400_000)]]);
        $this->clock->now += 600_001;
        $this->quietly(fn () => $this->call('/cron'));
        self::assertSame(['GET'], array_column($this->http->calls, 0));
        self::assertSame(1, $this->open());
    }

    public function testARefusalReservesNothing(): void
    {
        foreach ([new FakeHttp(['POST' => [new HttpResult(400, '{}')]]), new FakeHttp([], 500)] as $count => $http) {
            $this->http = $http;
            self::assertSame('error', self::data($this->quietly($this->participant(...)))['google_status']);
            self::assertCount(1 - $count, $http->calls);
        }
        self::assertSame(0, $this->open());
    }

    public function testTooManyRequestsAreRepeatedAfterAPause(): void
    {
        foreach ([new HttpResult(429, ''), new HttpResult(403, self::TOO_FAST)] as $answer) {
            $this->http = new FakeHttp(['POST' => [$answer, $answer, new HttpResult(200, '{}')]]);
            $start = $this->clock->now;
            self::assertArrayHasKey('google', self::data($this->participant()));
            self::assertGreaterThanOrEqual(3_000, $this->clock->now - $start);
        }
    }

    public function testEndlessRateLimitingIsNotReportedAsTheAccountLimit(): void
    {
        $this->http = new FakeHttp(['POST' => [new HttpResult(403, self::TOO_FAST)]]);
        $start = $this->clock->now;
        self::assertSame('error', self::data($this->quietly($this->participant(...)))['google_status']);
        self::assertCount(4, $this->http->calls);
        self::assertLessThanOrEqual(10_000, $this->clock->now - $start);
        self::assertSame(0, $this->open());
    }

    public function testAllPausesTogetherAreLimited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->participant();
        }
        $this->http = new FakeHttp(['DELETE' => [new HttpResult(429, '')]]);
        $start = $this->clock->now;
        $this->quietly(fn () => $this->call('/admin', ['action' => 'stop']));
        self::assertLessThanOrEqual(10_000, $this->clock->now - $start);
        self::assertSame(5, $this->open());
    }

    public function testAnInterruptedStopKeepsWhatWasDone(): void
    {
        $this->participant();
        $this->participant();
        $this->http = new FakeHttp();
        $this->http->onCall = function (): void {
            if (count($this->http->calls) === 2) {
                throw new \RuntimeException('killed');
            }
        };
        self::assertSame(500, $this->quietly(fn () => $this->call('/admin', ['action' => 'stop']))->status);
        self::assertSame(1, $this->open());
    }

    public function testAnAccountThatAppearsDuringTheStopIsNotHandedOut(): void
    {
        $this->http = new FakeHttp(['GET' => [new HttpResult(404, '')]]);
        $this->http->onCall = function (string $method): void {
            if ($method === 'POST') {
                $this->services()->workshop()->stop();
            }
        };
        $refused = $this->participant();
        self::assertSame([403, 'workshop_inactive'], [$refused->status, self::data($refused)['error']]);
        self::assertSame(['POST', 'GET', 'DELETE'], array_column($this->http->calls, 0));
        self::assertSame(0, $this->open());
    }

    public function testNoAddressIsIssuedWhenTheStopCameFirst(): void
    {
        $workshop = $this->services()->workshops->find($this->token);
        $this->services()->workshop()->stop();
        try {
            $this->services()->issuer()->issue($workshop, 'x.test');
            self::fail('An address was issued.');
        } catch (\Malzimail\Address\IssueRefused $refused) {
            self::assertSame('workshop_inactive', $refused->reason);
        }
        self::assertSame(0, $this->database->number('SELECT COUNT(*) FROM addresses'));
    }

    public function testUndeletableAccountsDoNotBlockTheOthers(): void
    {
        $registry = new AccountRegistry($this->database);
        for ($i = 0; $i < 51; $i++) {
            $this->services()->addresses->insert("p$i@x.test", $i, 1, $this->token);
            $registry->reserve("p$i@x.test", "p$i@x.test", 0);
        }
        $this->database->execute('UPDATE google_account_states SET unsettled_since = NULL');
        $this->http = new FakeHttp(['DELETE' => [new HttpResult(403, '')]]);
        $this->clock->now += 600_001;
        $this->quietly(fn () => $this->call('/cron'));
        self::assertCount(50, $this->http->calls);
        $this->http = new FakeHttp(['DELETE' => [new HttpResult(204, ''), new HttpResult(403, '')]]);
        $this->clock->now += 600_001;
        $this->quietly(fn () => $this->call('/cron'));
        self::assertStringContainsString('p50%40x.test', $this->http->calls[0][1]);
        self::assertSame(50, $this->open());
    }

    public function testTheDomainOfTheAccountsIsTheMailDomain(): void
    {
        $this->call('/admin', ['action' => 'stop']);
        $other = $this->call('/admin/google', ['subject' => 'admin@x.test', 'google_domain' => 'neu.test']);
        self::assertStringContainsString('Die Konto-Domain muss dieselbe sein wie bei den Mails: x.test', $other->body);
        self::assertSame('x.test', $this->services()->settings->get('google_account_domain'));

        // An instance from before this rule: addresses work, but nobody gets a login with another name.
        $this->services()->settings->set('google_account_domain', 'alt.test');
        $this->token = $this->startWorkshop();
        $this->http = new FakeHttp();
        $issued = self::data($this->quietly($this->participant(...)));
        self::assertSame('error', $issued['google_status']);
        self::assertSame([], $this->http->calls);
        self::assertIsString($issued['address']);
        $this->assertAddressWorks($issued['address']);
    }

    public function testTheGoogleAreaStaysWhileAccountsAreLeft(): void
    {
        $this->participant();
        $this->http = new FakeHttp(['DELETE' => [new HttpResult(403, '')]]);
        $this->quietly(fn () => $this->call('/admin', ['action' => 'stop']));
        $form = ['subject' => 'admin@x.test', 'google_domain' => 'neu.test'];
        self::assertSame(303, $this->call('/admin/mailbox', [...self::mailbox(), 'domain' => 'neu.test'])->status);
        self::assertStringContainsString('noch Wegwerf-Konten', $this->call('/admin/google', $form)->body);
        // A new key for the old area has to be possible, otherwise the accounts stay for good.
        self::assertSame(303, $this->call('/admin/google', [...$form, 'google_domain' => 'x.test'])->status);
        $this->http = new FakeHttp();
        $this->clock->now += 600_001;
        $this->call('/cron');
        self::assertSame(303, $this->call('/admin/google', $form)->status);
    }

    public function testAStopDeletesEveryAccount(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->participant();
        }
        $this->http = new FakeHttp();
        $this->call('/admin', ['action' => 'stop']);
        self::assertSame(array_fill(0, 12, 'DELETE'), array_column($this->http->calls, 0));
        self::assertSame(0, $this->open());
    }

    public function testAnAccountThatIsJustBeingCreatedIsLeftAlone(): void
    {
        $this->clock->now += 600_001; // the next cleanup is due
        $this->http = new FakeHttp();
        $this->http->onCall = function (): void {
            $this->http->onCall = null;
            $this->clock->now += 60_000;
            $this->call('/cron');
        };
        self::assertArrayHasKey('google', self::data($this->participant()));
        self::assertNotContains('DELETE', array_column($this->http->calls, 0));
        self::assertSame(1, $this->open());
    }

    private function participant(): Response
    {
        return $this->call('/api/address', ['x' => '1'], self::access('', $this->token));
    }

    private function open(): int
    {
        return $this->services()->addresses->countGoogle();
    }

    private function assertAddressWorks(string $address): void
    {
        self::assertSame(200, $this->call('/api/messages', [], self::access($address, $this->token))->status);
    }

    /** What Google answers about an account with our naming scheme. */
    private function account(string $login, int $createdMs): HttpResult
    {
        return new HttpResult(200, json_encode([
            'name' => ['givenName' => 'Workshop', 'familyName' => explode('@', $login)[0]],
            'creationTime' => gmdate('Y-m-d\TH:i:s.000\Z', intdiv($createdMs, 1000)),
        ], JSON_THROW_ON_ERROR));
    }
}
