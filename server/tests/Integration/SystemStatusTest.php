<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Http\HttpResult;
use Malzimail\Mail\MailProblem;
use Malzimail\Status\CleanupState;
use Malzimail\Status\GoogleState;
use Malzimail\Status\ProblemLog;
use Malzimail\Status\SystemStatus;
use Malzimail\Tests\FakeHttp;
use Malzimail\Tests\WebTestCase;

/** The state shown to the operator is measured, not assumed. */
final class SystemStatusTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
    }

    public function testAHealthyInstance(): void
    {
        $this->clock->now += 600_001;
        $this->call('/cron');
        self::assertTrue($this->state()->isEncryptionOk());
        self::assertSame(GoogleState::Ok, $this->state()->google());
        self::assertSame(CleanupState::Ok, $this->state()->cleanup());
        self::assertNull($this->state()->mailProblem());
        $times = [$this->state()->lastCleanupAt(), $this->state()->lastCronAt(), $this->state()->lastMailSyncAt()];
        self::assertSame([$this->clock->now, $this->clock->now, $this->clock->now], $times);
    }

    public function testAnUnreadableGoogleKeyIsAFailure(): void
    {
        $token = $this->startWorkshop();
        $this->call('/api/address', ['x' => '1'], self::access('', $token));
        $this->services()->settings->set('google_sa_key_enc', 'ENC2:' . base64_encode(str_repeat('x', 99)));
        $link = self::access('', $token);
        $issued = self::data($this->quietly(fn () => $this->call('/api/address', ['x' => '1'], $link)));
        self::assertSame('error', $issued['google_status']);
        self::assertFalse($this->state()->isEncryptionOk());
        self::assertSame(GoogleState::KeyUnreadable, $this->state()->google());
        $stop = self::data($this->quietly(fn () => $this->call('/admin', ['action' => 'stop'])));
        self::assertSame([0, 1, true], [$stop['deleted'], $stop['failed'], $stop['googleError']]);
        self::assertSame(200, $this->call('/datenschutz')->status);
        $form = $this->call('/admin/google', ['subject' => 'admin@x.test', 'google_domain' => 'x.test']);
        self::assertStringContainsString('Schlüsseldatei angeben', $form->body);
        $this->services()->settings->delete('google_sa_key_enc');
        self::assertSame(GoogleState::NotSetUp, $this->state()->google());
    }

    public function testAnUnreadableMailboxPasswordIsNeverSent(): void
    {
        $this->services()->settings->set('mail_password_enc', 'ENC2:' . base64_encode(str_repeat('x', 99)));
        $this->clock->now += 10_000;
        $this->quietly(fn () => $this->services()->mailSync()->run());
        self::assertSame(MailProblem::Password, $this->state()->mailProblem());
        self::assertFalse($this->state()->isEncryptionOk());
        $form = $this->call('/admin/mailbox', [...self::mailbox(), 'password' => '']);
        self::assertStringContainsString('Passwort des Postfachs eintragen', $form->body);
    }

    public function testAFailedDeletionIsRememberedUntilItWorks(): void
    {
        $this->call('/api/address', ['x' => '1'], self::access('', $this->startWorkshop()));
        $this->http = new FakeHttp([], 401);
        $this->clock->now += 48 * 3_600_000;
        $this->quietly(fn () => $this->call('/cron'));
        self::assertSame(GoogleState::Failing, $this->state()->google());
        self::assertSame('google_token_failed 401', $this->state()->googleProblem()?->code);
        self::assertSame($this->clock->now, $this->state()->googleProblem()->at);
        $this->http = new FakeHttp(['DELETE' => [new HttpResult(403, '')]]);
        $this->clock->now += 600_001;
        $this->quietly(fn () => $this->call('/cron'));
        self::assertSame('delete 403', $this->state()->googleProblem()?->code);
        self::assertSame(1, $this->state()->overdueAccounts());
        $this->services()->problems->forget(ProblemLog::GOOGLE_REMOVE);
        self::assertSame(GoogleState::Overdue, $this->state()->google());
        $this->http = new FakeHttp();
        $this->clock->now += 600_001;
        $this->call('/cron');
        self::assertSame([GoogleState::Ok, 0], [$this->state()->google(), $this->state()->overdueAccounts()]);
    }

    public function testExpiredAccountsAreOverdueAfterADay(): void
    {
        $this->call('/api/address', ['x' => '1'], self::access('', $this->startWorkshop()));
        $this->clock->now += 48 * 3_600_000 + 26 * 3_600_000 - 1;
        self::assertSame(0, $this->state()->overdueAccounts());
        $this->clock->now += 1;
        self::assertSame(1, $this->state()->overdueAccounts());
    }

    public function testAMissingOrFailingCleanupIsVisible(): void
    {
        $this->services()->settings->delete('cleanup_last_at');
        self::assertSame(CleanupState::Never, $this->state()->cleanup());
        $this->clock->now += 600_001;
        $this->call('/cron');
        $this->clock->now += 26 * 3_600_000;
        self::assertSame(CleanupState::Ok, $this->state()->cleanup());
        $this->clock->now += 1;
        self::assertSame(CleanupState::Late, $this->state()->cleanup());

        // One broken step neither stops the others nor stays unnoticed.
        $this->call('/api/address', ['x' => '1'], self::access('', $this->startWorkshop()));
        $this->clock->now += 49 * 3_600_000;
        $this->database->execute('RENAME TABLE messages TO messages_away');
        try {
            $this->quietly(fn () => $this->call('/cron'));
        } finally {
            $this->database->execute('RENAME TABLE messages_away TO messages');
        }
        self::assertSame(0, $this->services()->addresses->countGoogle());
        self::assertSame(CleanupState::Failing, $this->state()->cleanup());
        self::assertSame('messages', $this->state()->cleanupProblem()?->code);
    }

    public function testTheCauseOfAMailProblemIsKnown(): void
    {
        $this->imap->isDown = true;
        self::assertSame(MailProblem::Server, $this->problemAfterSync());
        $this->imap->isDown = false;
        $this->database->execute('RENAME TABLE mail_attempts TO mail_attempts_away');
        try {
            self::assertSame(MailProblem::Database, $this->problemAfterSync());
        } finally {
            $this->database->execute('RENAME TABLE mail_attempts_away TO mail_attempts');
        }
        $this->imap = new \Malzimail\Tests\FakeImap([], 'geändert');
        self::assertSame(MailProblem::Login, $this->problemAfterSync());
    }

    private function problemAfterSync(): ?MailProblem
    {
        $this->clock->now += 10_000;
        $this->quietly(fn () => $this->services()->mailSync()->run());
        self::assertTrue($this->services()->mailSync()->hasFailed());

        return $this->state()->mailProblem();
    }

    private function state(): SystemStatus
    {
        return $this->services()->status();
    }
}
