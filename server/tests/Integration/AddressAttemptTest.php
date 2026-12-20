<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Http\Response;
use Malzimail\Tests\WebTestCase;
use PHPUnit\Framework\Attributes\TestWith;

/** A request for an address that is sent again must not cost a second address and account. */
final class AddressAttemptTest extends WebTestCase
{
    private const string REMEMBERED = "SELECT COUNT(*) FROM settings WHERE name LIKE 'attempt:%'";

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        $this->token = $this->startWorkshop();
        $this->cookies = [];
    }

    public function testARepeatedRequestGetsTheSameAddress(): void
    {
        $attempt = str_repeat('a1', 16);
        $first = $this->requestAs($attempt);
        $accounts = $this->services()->addresses->countGoogle();
        $again = $this->requestAs($attempt);
        self::assertSame(self::data($first), self::data($again));
        self::assertSame($first->cookies, $again->cookies);
        self::assertSame($accounts, $this->services()->addresses->countGoogle());
        $other = $this->requestAs(str_repeat('a2', 16));
        self::assertNotSame(self::data($first)['address'], self::data($other)['address']);
        self::assertSame(403, $this->requestAs($attempt, 'falsch')->status);
        // Nobody can read the address out of the remembered answer.
        self::assertIsString(self::data($first)['address']);
        $name = explode('@', self::data($first)['address'])[0];
        self::assertSame(0, $this->database->number(
            "SELECT COUNT(*) FROM settings WHERE value LIKE CONCAT('%', ?, '%')",
            [$name],
        ));
    }

    public function testARepeatedRequestWaitsForTheFirstOne(): void
    {
        $attempt = str_repeat('b1', 16);
        $second = null;
        $this->http->onCall = function () use ($attempt, &$second): void {
            $this->http->onCall = null;
            $second = $this->requestAs($attempt);
        };
        $first = $this->requestAs($attempt);
        self::assertInstanceOf(Response::class, $second);
        self::assertSame([503, '{"error":"busy"}'], [$second->status, $second->body]);
        self::assertSame(200, $first->status);
        self::assertSame(self::data($first), self::data($this->requestAs($attempt)));
    }

    public function testARefusedOrEndedAttemptStartsAgain(): void
    {
        $attempt = str_repeat('c1', 16);
        $this->services()->workshop()->stop();
        $refusals = [$this->requestAs($attempt)->body, $this->requestAs($attempt)->body];
        self::assertSame(array_fill(0, 2, '{"error":"workshop_inactive"}'), $refusals);
        $this->token = $this->startAnotherWorkshop();
        $first = self::data($this->requestAs($attempt));
        $this->clock->now += 49 * 3_600_000;
        self::assertNotSame($first['address'], self::data($this->requestAs($attempt))['address']);
    }

    public function testRememberedAnswersAreDeletedAfterAnHour(): void
    {
        $this->requestAs(str_repeat('d1', 16));
        self::assertGreaterThan(0, $this->database->number(self::REMEMBERED));
        $this->clock->now += 3_600_001;
        $this->call('/cron');
        self::assertSame(0, $this->database->number(self::REMEMBERED));
    }

    public function testStoppingDeletesTheRememberedAnswersAtOnce(): void
    {
        $this->requestAs(str_repeat('d2', 16));
        self::assertGreaterThan(0, $this->database->number(self::REMEMBERED));
        $this->services()->workshop()->stop();
        self::assertSame(0, $this->database->number(self::REMEMBERED));
    }

    /** After a crash the same browser gets its address two minutes later, but never two at once. */
    #[TestWith([119_000, 503])]
    #[TestWith([121_000, 200])]
    public function testAnAttemptIsBlockedForTwoMinutes(int $later, int $status): void
    {
        $attempt = str_repeat('e1', 16);
        $second = null;
        $this->http->onCall = function () use ($attempt, $later, &$second): void {
            $this->http->onCall = null;
            $this->clock->now += $later;
            $second = $this->requestAs($attempt);
        };
        $this->requestAs($attempt);
        self::assertInstanceOf(Response::class, $second);
        self::assertSame($status, $second->status);
    }

    #[TestWith([''])]
    #[TestWith(['1'])]
    #[TestWith(['A1A1A1A1A1A1A1A1A1A1A1A1A1A1A1A1'])]
    #[TestWith(["a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1\n"])]
    public function testOnlyARealNumberIsRemembered(string $attempt): void
    {
        $first = self::data($this->requestAs($attempt));
        self::assertIsString($first['address']);
        self::assertNotSame($first['address'], self::data($this->requestAs($attempt))['address']);
        self::assertSame(0, $this->database->number(self::REMEMBERED));
    }

    private function requestAs(string $id, ?string $token = null): Response
    {
        $access = self::access('', $token ?? $this->token);

        return $this->call('/api/address', ['x' => '1'], [...$access, 'HTTP_X_ATTEMPT' => $id]);
    }

    private function startAnotherWorkshop(): string
    {
        $this->adminPage();

        return $this->startWorkshop();
    }
}
