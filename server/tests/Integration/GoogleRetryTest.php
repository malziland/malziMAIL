<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Google\GoogleDirectory;
use Malzimail\Google\GoogleFailure;
use Malzimail\Http\HttpResult;
use Malzimail\Http\Response;
use Malzimail\Tests\FakeHttp;
use Malzimail\Tests\WebTestCase;

/** Google answers "503" when accounts are created too quickly, sometimes after creating the account. */
final class GoogleRetryTest extends WebTestCase
{
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        $this->token = $this->startWorkshop();
    }

    public function testABusyGoogleIsAskedAgainAfterAPause(): void
    {
        $this->http = self::google(503, 200);
        $start = $this->clock->now;
        self::assertArrayHasKey('google', self::data($this->participant()));
        self::assertSame(['POST', 'POST'], $this->methods());
        self::assertGreaterThanOrEqual(1_000, $this->clock->now - $start);
    }

    public function testTheRepetitionsEndInTime(): void
    {
        $this->http = self::google(503);
        $start = $this->clock->now;
        self::assertSame('error', self::data($this->quietly($this->participant(...)))['google_status']);
        self::assertSame(4, count($this->http->calls));
        self::assertLessThanOrEqual(10_000, $this->clock->now - $start);
        self::assertSame(1, $this->open());
    }

    public function testASlowAndBusyGoogleIsNotAskedAgain(): void
    {
        $this->http = self::google(503);
        $this->http->onCall = function (): void {
            $this->clock->now += 15_000;
        };
        $this->quietly($this->participant(...));
        self::assertSame(['POST'], $this->methods());
    }

    public function testABusyAnswerIsRememberedUntilTheRequestIsOver(): void
    {
        $this->http = self::google(503, 429, 409, 409, 200);
        $this->answerFind(['name' => ['givenName' => 'Eva']]);
        self::assertArrayHasKey('google', self::data($this->participant()));
        // The second "taken" belongs to a new name that was asked for only once, so it is not looked up.
        self::assertSame(['POST', 'POST', 'POST', 'GET', 'POST', 'POST'], $this->methods());
    }

    public function testAnAccountThatWasCreatedAfterAllIsUsed(): void
    {
        foreach (['Y-m-d\TH:i:s.000\Z', 'U000'] as $format) {
            $this->http = self::google(503, 409);
            $this->answerFind(['creationTime' => gmdate($format, intdiv($this->clock->now, 1000))]);
            self::assertArrayHasKey('google', self::data($this->participant()));
            self::assertSame(['POST', 'POST', 'GET'], $this->methods());
        }
        self::assertSame(2, $this->open());
        self::assertSame(0, $this->database->number('SELECT COUNT(*) FROM google_account_states'));
    }

    public function testAnAccountOfSomebodyElseIsLeftAloneAndTheNameReplaced(): void
    {
        $foreign = [
            ['creationTime' => gmdate('Y-m-d\TH:i:s\Z', intdiv($this->clock->now, 1000) - 86_400)],
            ['creationTime' => ''],
            ['name' => ['givenName' => 'Eva']],
            ['name' => ['familyName' => 'Muster']],
        ];
        foreach ($foreign as $index => $difference) {
            $this->http = self::google(503, 409, 200);
            $this->answerFind($difference);
            $issued = self::data($this->participant());
            self::assertArrayHasKey('google', $issued);
            self::assertSame(['POST', 'POST', 'GET', 'POST'], $this->methods());
            self::assertSame($index + 1, $this->open());
            self::assertIsString($issued['address']);
            self::assertStringContainsString($issued['address'], $this->http->calls[3][2]);
            self::assertStringNotContainsString($issued['address'], $this->http->calls[0][2]);
        }
    }

    public function testAnUnclearOwnerKeepsTheAccountInMind(): void
    {
        foreach ([404, 403, 0] as $index => $status) {
            $this->http = self::google(503, 409);
            $this->http->answer('GET', new HttpResult($status, '{}'));
            $issued = self::data($this->quietly($this->participant(...)));
            self::assertSame('error', $issued['google_status']);
            self::assertSame($index + 1, $this->open());
        }
        $this->http = new FakeHttp();
        $this->answerFind([]);
        $this->clock->now += 600_001;
        $this->call('/cron');
        self::assertSame(['GET', 'DELETE', 'GET', 'DELETE', 'GET', 'DELETE'], $this->methods());
        self::assertSame(0, $this->open());
    }

    public function testARefusalAfterABusyAnswerForgetsNothing(): void
    {
        $this->http = new FakeHttp(['POST' => [
            new HttpResult(503, ''),
            new HttpResult(412, '{"message":"user limit exceeded"}'),
        ]]);
        self::assertSame('limit', self::data($this->quietly($this->participant(...)))['google_status']);
        self::assertSame(1, $this->open());
    }

    public function testTheLogTellsTooFastFromRefused(): void
    {
        self::assertSame('create too_fast', new GoogleFailure(GoogleDirectory::CREATE, 429)->code());
        self::assertSame('create 403', new GoogleFailure(GoogleDirectory::CREATE, 403)->code());
    }

    private static function google(int ...$statuses): FakeHttp
    {
        $answers = array_map(fn (int $one) => new HttpResult($one, '{}'), array_values($statuses));

        return new FakeHttp(['POST' => $answers]);
    }

    /**
     * Google finds an account like ours, except for these values.
     *
     * @param array{creationTime?: string, name?: array<string, string>} $difference
     */
    private function answerFind(array $difference): void
    {
        $http = $this->http;
        $http->onCall = function (string $method) use ($http, $difference): void {
            if ($method === 'GET') {
                $login = rawurldecode(basename($http->calls[count($http->calls) - 1][1]));
                $http->answer('GET', new HttpResult(200, json_encode([
                    'creationTime' => $difference['creationTime']
                        ?? gmdate('Y-m-d\TH:i:s.000\Z', intdiv($this->clock->now, 1000)),
                    'name' => [
                        'givenName' => 'Workshop',
                        'familyName' => explode('@', $login)[0],
                        ...$difference['name'] ?? [],
                    ],
                ], JSON_THROW_ON_ERROR)));
            }
        };
    }

    private function participant(): Response
    {
        return $this->call('/api/address', ['x' => '1'], self::access('', $this->token));
    }

    /** @return list<string> */
    private function methods(): array
    {
        return array_column($this->http->calls, 0);
    }

    private function open(): int
    {
        return $this->services()->addresses->countGoogle();
    }
}
