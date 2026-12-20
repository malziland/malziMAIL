<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Status\ProblemLog;
use Malzimail\Tests\WebTestCase;

/** What the operator reads in the system check follows the measured state. */
final class SystemCheckTest extends WebTestCase
{
    private const int DAY = 86_400_000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        $this->clock->now += 600_001;
        $this->call('/cron');
    }

    public function testAHealthyInstanceIsOkInEveryLine(): void
    {
        self::assertSame(['ok', 'ok', 'ok', 'ok'], array_column($this->check(), 'state'));
        self::assertSame(['mail', 'google', 'encryption', 'cleanup'], array_keys($this->check()));
        $page = $this->call('/admin')->body;
        self::assertStringContainsString('<dt>Tägliches Aufräumen</dt><dd id="sc-cleanup">', $page);
        self::assertStringContainsString('<span class="gdot gdot--ok">✓ ok</span>', $page);
        self::assertStringNotContainsString('Mail-Domain', $page);
    }

    public function testTimesAreShownInLocalTime(): void
    {
        $this->services()->settings->set('cron_last_at', (string) (strtotime('2026-07-01 02:12 UTC') * 1000));
        $this->clock->now = strtotime('2026-07-01 12:00 UTC') * 1000;
        self::assertSame('(zuletzt heute, 04:12)', $this->check()['cleanup']['note']);
        $this->clock->now = strtotime('2026-07-01 23:00 UTC') * 1000;
        self::assertSame('(zuletzt 01.07., 04:12)', $this->check()['cleanup']['note']);
    }

    public function testAMissingCronJobIsAWarning(): void
    {
        $this->clock->now += 3 * self::DAY;
        self::assertSame(
            ['warn', 'Seit 3 Tagen nicht gelaufen, bitte Cronjob prüfen'],
            $this->line('cleanup'),
        );
        $this->services()->settings->delete('cron_last_at');
        self::assertSame(['warn', 'Noch nie gelaufen, bitte Cronjob prüfen'], $this->line('cleanup'));
    }

    public function testAnUnfinishedCleanupIsAnError(): void
    {
        $this->quietly(fn () => $this->services()->problems->remember(ProblemLog::CLEANUP, 'messages'));
        self::assertSame(['bad', 'Nicht vollständig, bitte Fehlerprotokoll prüfen'], $this->line('cleanup'));
    }

    public function testGoogleProblemsAreNamed(): void
    {
        $this->quietly(fn () => $this->services()->problems->remember(ProblemLog::GOOGLE_CREATE, 'create 403'));
        self::assertSame(['bad', 'Letzter Zugriff fehlgeschlagen, bitte Google-Zugang prüfen'], $this->line('google'));
        $this->services()->problems->forget(ProblemLog::GOOGLE_CREATE);
        $this->call('/api/address', ['x' => '1'], self::access('', $this->startWorkshop()));
        $this->clock->now += 4 * self::DAY;
        self::assertSame(['bad', '1 nicht gelöscht, bitte Google-Zugang prüfen'], $this->line('google'));
        $this->services()->settings->set('google_sa_key_enc', 'ENC2:' . base64_encode(str_repeat('x', 99)));
        self::assertSame(['bad', 'Schlüssel nicht lesbar, bitte neu eingeben'], $this->line('google'));
        self::assertSame(['bad', 'Zugänge nicht lesbar, bitte neu eingeben'], $this->line('encryption'));
        $this->services()->settings->delete('google_sa_key_enc');
        self::assertSame(['none', 'nicht eingerichtet'], $this->line('google'));
    }

    public function testMailProblemsAreNamed(): void
    {
        $this->imap->isDown = true;
        $this->clock->now += 10_000;
        $this->quietly(fn () => $this->services()->mailSync()->run());
        self::assertSame(['bad', 'Nicht erreichbar, bitte Postfach prüfen'], $this->line('mail'));
        $this->imap->isDown = false;
        $this->clock->now += 10_000;
        $this->services()->mailSync()->run();
        self::assertSame(['ok', '✓ ok'], $this->line('mail'));
        self::assertSame('(noch keine E-Mail)', $this->check()['mail']['note']);
        $this->services()->settings->delete('mail_last_ok_at');
        self::assertSame(['none', 'noch nicht abgerufen'], $this->line('mail'));
    }

    /** @return array{string, string} state and text without the dot */
    private function line(string $name): array
    {
        $line = $this->check()[$name];

        return [$line['state'], str_replace('● ', '', $line['text'])];
    }

    /** @return array<string, array{state: string, text: string, note: string}> */
    private function check(): array
    {
        /** @var array<string, array{state: string, text: string, note: string}> */
        return self::data($this->call('/admin?fragment=google-count'))['sc'];
    }
}
