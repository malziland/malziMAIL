<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Http\HttpResult;
use Malzimail\Security\Cipher;
use Malzimail\Status\ProblemLog;
use Malzimail\Tests\FakeHttp;
use Malzimail\Tests\WebTestCase;

/** The system check gives an alarm when something is wrong, and stops when it is over. */
final class AlarmTest extends WebTestCase
{
    private const array OK = ['ok', '✓ ok'];
    private const array FAILED = ['bad', 'Letzter Zugriff fehlgeschlagen, bitte Google-Zugang prüfen'];
    private const array LIMIT = ['warn', 'Kontenlimit erreicht, bitte bei Google erhöhen'];
    private const int DAY = 86_400_000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        $this->startWorkshop();
    }

    public function testAFullAccountLimitIsAHintUntilThereIsRoomAgain(): void
    {
        $this->participant();
        $this->http = self::refusing(412, '{"message":"Domain user limit reached."}');
        $this->quietly($this->participant(...));
        self::assertSame(self::LIMIT, $this->checkLine('google'));
        self::assertNull($this->services()->status()->googleProblem());
        $this->visit();
        self::assertSame(self::LIMIT, $this->checkLine('google'));
        $this->call('/admin', ['action' => 'stop']);
        self::assertSame(self::OK, $this->checkLine('google'));
    }

    public function testTheHintAboutTheLimitEndsAfterADay(): void
    {
        $this->http = self::refusing(412, '{"message":"Domain user limit reached."}');
        $this->quietly($this->participant(...));
        $this->clock->now += self::DAY - 1;
        $this->call('/cron');
        self::assertSame(self::LIMIT, $this->checkLine('google'));
        $this->clock->now += 600_001;
        $this->call('/cron');
        self::assertSame(self::OK, $this->checkLine('google'));
    }

    public function testAShortFailureWhileCreatingEndsWithTheNextVisit(): void
    {
        $this->http = new FakeHttp([], 401);
        $this->quietly($this->participant(...));
        self::assertSame(self::FAILED, $this->checkLine('google'));
        $this->http = new FakeHttp();
        $this->visit();
        self::assertSame(self::OK, $this->checkLine('google'));
    }

    public function testARefusedCreationStaysUntilAnAccountCanBeCreated(): void
    {
        $this->http = self::refusing(403, '{}');
        $this->quietly($this->participant(...));
        $this->clock->now += self::DAY;
        $this->call('/cron');
        self::assertSame(self::FAILED, $this->checkLine('google'));
        $this->http = new FakeHttp();
        $this->participant();
        self::assertSame(self::OK, $this->checkLine('google'));
    }

    public function testAFailedDeletionIsOverAsSoonAsItWorks(): void
    {
        $this->participant();
        $this->http = new FakeHttp(['DELETE' => [new HttpResult(403, '')]]);
        $this->quietly(fn () => $this->call('/admin', ['action' => 'stop']));
        self::assertSame('bad', $this->checkLine('google')[0]);
        $this->http = new FakeHttp();
        $this->visit();
        self::assertSame(self::OK, $this->checkLine('google'));
    }

    public function testAWithdrawnAccessIsNoticedWithoutAnyWorkshop(): void
    {
        $this->http = new FakeHttp([], 401);
        $this->clock->now += self::DAY;
        $this->quietly(fn () => $this->call('/cron'));
        self::assertSame(self::FAILED, $this->checkLine('google'));
        $this->http = new FakeHttp(['GET' => [new HttpResult(403, '{}')]]);
        $this->clock->now += self::DAY;
        $this->quietly(fn () => $this->call('/cron'));
        self::assertSame('list 403', $this->services()->status()->googleProblem()?->code);
        $this->http = new FakeHttp();
        $this->visit();
        self::assertSame(self::OK, $this->checkLine('google'));
    }

    public function testTheConnectionIsTestedOnceADayAndWithoutDataAboutPeople(): void
    {
        $this->http = new FakeHttp();
        $this->visit();
        self::assertSame('', $this->requests());
        $this->call('/cron'); // the cleanup is not due again, the test is
        self::assertMatchesRegularExpression('/^GET \S+fields=kind\S+$/', $this->requests());
        $this->participant();
        $this->http = new FakeHttp();
        $this->clock->now += 2 * self::DAY;
        $this->call('/cron');
        self::assertMatchesRegularExpression('/^DELETE \S+$/', $this->requests());
    }

    public function testNobodyCanMakeTheProgramAskGoogleAllTheTime(): void
    {
        $this->http = new FakeHttp();
        for ($i = 0; $i < 20; $i++) {
            $this->call('/cron');
            $this->clock->now += 1_000;
        }
        self::assertCount(1, $this->http->calls);
        $this->clock->now += 600_000;
        $this->call('/cron');
        self::assertCount(2, $this->http->calls);
    }

    public function testAnUnclearCreationIsNoLastingProblem(): void
    {
        foreach (['create 408', 'create 409'] as $code) {
            $this->services()->problems->remember(ProblemLog::GOOGLE_CREATE, $code);
            self::assertSame(self::FAILED, $this->checkLine('google'));
            $this->visit();
            self::assertSame(self::OK, $this->checkLine('google'));
        }
    }

    public function testEveryProofThatItWorksEndsTheAlarm(): void
    {
        $access = fn () => $this->services()->problems->remember(ProblemLog::GOOGLE_ACCESS, 'list 403');
        $access();
        $this->participant();
        self::assertSame(self::OK, $this->checkLine('google'));
        $access();
        $this->services()->problems->remember(ProblemLog::GOOGLE_REMOVE, 'delete 403');
        $this->call('/admin', ['action' => 'stop']);
        self::assertSame(self::OK, $this->checkLine('google'));
        $this->services()->problems->remember(ProblemLog::GOOGLE_REMOVE, 'delete 403');
        $this->visit(); // nothing is left to delete
        self::assertSame(self::OK, $this->checkLine('google'));
        $access();
        $this->services()->settings->set('cleanup_last_at', (string) $this->clock->now);
        $this->call('/admin/google', [
            'subject' => 'admin@x.test',
            'google_domain' => 'x.test',
            'sa_key' => self::serviceAccountKey(),
        ]);
        self::assertSame(self::OK, $this->checkLine('google'));
    }

    public function testTheDailyRunCountsOnlyAfterACompleteCleanup(): void
    {
        $settings = $this->services()->settings;
        $this->visit();
        $this->call('/cron'); // the visitor has just caused the cleanup
        self::assertSame((string) $this->clock->now, $settings->get('cron_last_at'));
        $before = $settings->get('cron_last_at');
        $this->clock->now += self::DAY;
        $settings->set('lease:cleanup', (string) ($this->clock->now + 1)); // another request is still at it
        $this->call('/cron');
        self::assertSame($before, $settings->get('cron_last_at'));
    }

    private function requests(): string
    {
        return implode(' ', array_map(fn (array $call) => "$call[0] $call[1]", $this->http->calls));
    }

    public function testACleanupThatDiesIsShown(): void
    {
        $this->participant();
        $this->visit();
        $this->clock->now += 2 * self::DAY;
        $before = [];
        $this->http->onCall = function () use (&$before): void {
            foreach (['unfinished:cleanup', 'cron_last_at', 'cleanup_last_at'] as $name) {
                $before[$name] = $this->services()->settings->get($name);
            }
        };
        $this->call('/cron');
        self::assertSame(self::OK, $this->checkLine('cleanup'));
        // As if the web host had ended the program in the middle.
        foreach ($before as $name => $value) {
            $this->services()->settings->set($name, $value);
        }
        self::assertSame(['warn', 'Noch nie gelaufen, bitte Cronjob prüfen'], $this->checkLine('cleanup'));
        $this->clock->now += 300_000; // until now it could still be running
        self::assertSame('warn', $this->checkLine('cleanup')[0]);
        $this->clock->now++;
        self::assertSame(['bad', 'Abgebrochen, bitte Fehlerprotokoll prüfen'], $this->checkLine('cleanup'));
        $this->clock->now += 600_001;
        $this->call('/cron');
        self::assertSame(self::OK, $this->checkLine('cleanup'));
    }

    public function testNoMailCanCauseAnAlarmAboutTheEncryption(): void
    {
        $address = self::data($this->participant())['address'];
        self::assertIsString($address);
        $subject = '=?UTF-8?B?' . base64_encode(Cipher::UNREADABLE) . '?=';
        $this->imap->mails = [1 => "To: $address\r\nSubject: $subject\r\n\r\nx"];
        $this->visit();
        self::assertSame(Cipher::UNREADABLE, self::mailsOf($this->services()->messages, $address)[0]['subject']);
        self::assertSame(self::OK, $this->checkLine('encryption'));
        // Mails from before a change of the key: entering the access data again would not help.
        $this->database->execute('UPDATE messages SET subject = ?', ['ENC2:' . base64_encode(str_repeat('x', 99))]);
        self::assertContains('✓ ok', $this->checkLine('encryption'));
    }

    public function testTheDailyCallEndsInTimeWhenGoogleNeverAnswers(): void
    {
        $this->participant();
        $this->participant();
        $this->imap->mails = array_fill(1, 1000, 'weg');
        $this->imap->onFetch = function (): void {
            $this->clock->now += 100;
        };
        $hang = function (): void {
            $this->clock->now += 20_000;
        };
        $this->http = new FakeHttp([], 0);
        $this->http->onToken = $hang;
        $this->clock->now += 2 * self::DAY;
        self::assertSame(40_000, $this->dailyDuration());
        self::assertLessThan(1000, count($this->imap->mails));

        // Signing in works, but every other request hangs.
        $this->http = new FakeHttp(['DELETE' => [new HttpResult(0, '')]]);
        $this->http->onCall = $hang;
        $this->clock->now += self::DAY;
        self::assertSame(40_000, $this->dailyDuration());
        self::assertSame(['DELETE'], array_column($this->http->calls, 0));
    }

    private function dailyDuration(): int
    {
        $start = $this->clock->now;
        $this->quietly(fn () => $this->call('/cron'));

        return $this->clock->now - $start;
    }

    private function participant(): \Malzimail\Http\Response
    {
        $token = $this->services()->settings->get('default_workshop_token');

        return $this->call('/api/address', ['x' => '1'], self::access('', $token));
    }

    /** Somebody opens a page when the next cleanup is due. */
    private function visit(): void
    {
        $this->clock->now += 600_001;
        $this->call('/');
    }

    private static function refusing(int $status, string $body): FakeHttp
    {
        return new FakeHttp(['POST' => [new HttpResult($status, $body)]]);
    }
}
