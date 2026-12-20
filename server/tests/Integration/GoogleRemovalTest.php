<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Http\HttpResult;
use Malzimail\Tests\FakeHttp;
use Malzimail\Tests\WebTestCase;

/** An account counts as deleted only when Google has said so. */
final class GoogleRemovalTest extends WebTestCase
{
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        $this->token = $this->startWorkshop();
    }

    public function testALostAnswerToADeletionIsNotASuccess(): void
    {
        $this->call('/api/address', ['x' => '1'], self::access('', $this->token));
        $this->http = new FakeHttp(['DELETE' => [new HttpResult(0, '')]]);
        $result = $this->quietly(fn () => $this->services()->workshop()->stop())->toArray();
        self::assertSame([0, 1], [$result['deleted'], $result['failed']]);
        self::assertSame(1, $this->open());

        $this->http = new FakeHttp();
        $this->clock->now += 600_001;
        $this->call('/cron');
        self::assertSame(['DELETE'], array_column($this->http->calls, 0));
        self::assertSame(0, $this->open());
    }

    public function testAnAccountOfAStoppedWorkshopIsRememberedUntilItIsGone(): void
    {
        foreach ([0, 503, 404] as $status) {
            $address = $this->addressIssuedDuringAStop($status);
            self::assertSame(['POST', 'GET', 'DELETE'], array_column($this->http->calls, 0));
            self::assertSame(1, $this->open(), "The account was forgotten after the answer $status.");

            $this->http = new FakeHttp(['GET' => [$this->account($address)]]);
            $this->clock->now += 600_001;
            $this->call('/cron');
            self::assertSame(['GET', 'DELETE'], array_column($this->http->calls, 0));
            self::assertSame(0, $this->open());
            $this->token = $this->startWorkshop();
        }
    }

    /** The workshop is stopped while Google creates the account, and the deletion gets this answer. */
    private function addressIssuedDuringAStop(int $deletionStatus): string
    {
        $this->http = new FakeHttp([
            'GET' => [new HttpResult(404, '')],
            'DELETE' => [new HttpResult($deletionStatus, '')],
        ]);
        $this->http->onCall = function (string $method): void {
            if ($method === 'POST') {
                $this->services()->workshop()->stop();
            }
        };
        $ask = fn (): int => $this->call('/api/address', ['x' => '1'], self::access('', $this->token))->status;
        // "No such account" is no failure, so only the other answers are logged.
        self::assertSame(403, $deletionStatus === 404 ? $ask() : $this->quietly($ask));
        $row = $this->database->row('SELECT google_login FROM addresses WHERE google_login IS NOT NULL');

        return (string) ($row['google_login'] ?? '');
    }

    private function account(string $login): HttpResult
    {
        return new HttpResult(200, json_encode([
            'name' => ['givenName' => 'Workshop', 'familyName' => explode('@', $login)[0]],
            'creationTime' => gmdate('Y-m-d\TH:i:s.000\Z', intdiv($this->clock->now, 1000)),
        ], JSON_THROW_ON_ERROR));
    }

    private function open(): int
    {
        return $this->services()->addresses->countGoogle();
    }
}
