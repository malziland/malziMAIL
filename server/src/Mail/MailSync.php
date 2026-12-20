<?php

declare(strict_types=1);

namespace Malzimail\Mail;

use Malzimail\Status\ProblemLog;
use Malzimail\Support\ErrorSummary;

/** Collects new mails while pages are being used; one request works, the others go on. */
final readonly class MailSync
{
    public const string JOB = 'mail';

    private const int MAX_DURATION_MS = 60_000;
    private const int PAUSE_MS = 4_000;

    /** A participant is waiting for the answer. */
    private const int PAGE_BUDGET_MS = 15_000;

    /** Web hosts usually end a request after 30 to 60 seconds. */
    private const int DRAIN_BUDGET_MS = 25_000;

    public function __construct(
        private MailboxSettings $mailbox,
        private MailDelivery $delivery,
        private MailAttempts $attempts,
        private SyncTools $tools,
    ) {
    }

    /** Never throws: the stored mails stay readable even when the mail server is down. */
    public function run(): void
    {
        $this->collect(self::PAGE_BUDGET_MS, true);
    }

    /** For the daily call, when nobody is waiting: empties the mailbox as far as the time allows. */
    public function drain(int $leftMs = self::DRAIN_BUDGET_MS): void
    {
        if ($leftMs > 0) {
            $this->collect(min($leftMs, self::DRAIN_BUDGET_MS), false);
        }
    }

    public function hasFailed(): bool
    {
        return $this->tools->settings->get('mail_sync_failed') === '1';
    }

    private function collect(int $budgetMs, bool $onlyOneBatch): void
    {
        if (!$this->mailbox->isComplete() || !$this->tools->lease->acquire(self::JOB, self::MAX_DURATION_MS)) {
            return;
        }
        $parser = new MessageParser($this->mailbox->domain());
        $collector = new MailCollector($this->delivery, $parser, $this->attempts, $this->tools->clock);
        try {
            $this->tools->unfinished->begin(self::JOB);
            $collector->collect($this->mailbox->open(), $budgetMs, $onlyOneBatch);
            $this->succeeded();
        } catch (\Throwable $error) {
            error_log('Mail collection failed: ' . ErrorSummary::of($error));
            $this->tools->problems->remember(ProblemLog::MAIL, MailProblem::of($error)->value);
            $this->tools->settings->set('mail_sync_failed', '1');
        } finally {
            $this->rememberDropped($collector->dropped);
            $this->tools->unfinished->end(self::JOB);
            $this->tools->lease->release(self::JOB, self::PAUSE_MS);
        }
    }

    private function rememberDropped(int $count): void
    {
        if ($count > 0) {
            $total = $count + $this->tools->problems->recentCount(ProblemLog::MAIL_DROPPED);
            $this->tools->problems->remember(ProblemLog::MAIL_DROPPED, (string) $total);
        }
    }

    private function succeeded(): void
    {
        // A mail on hold is tried again in two minutes. Until then nobody knows whether the cause is gone.
        if ($this->hasFailed() && $this->attempts->countHeld() > 0) {
            return;
        }
        $this->tools->settings->set('mail_last_ok_at', (string) $this->tools->clock->nowMs());
        $this->tools->problems->forget(ProblemLog::MAIL);
        if ($this->hasFailed()) {
            $this->tools->settings->set('mail_sync_failed', '0');
        }
    }
}
