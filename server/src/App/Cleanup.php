<?php

declare(strict_types=1);

namespace Malzimail\App;

use Malzimail\Google\GoogleUpkeep;
use Malzimail\Mail\MailAttempts;
use Malzimail\Mail\MailSync;
use Malzimail\Mail\MessageRepository;
use Malzimail\Status\ProblemLog;
use Malzimail\Support\ErrorSummary;

/** Deletes everything that has expired. Safe to call at any time and by anyone. */
final readonly class Cleanup
{
    public const string JOB = 'cleanup';

    private const int MAX_DURATION_MS = 120_000;
    private const int PAUSE_MS = 600_000;
    private const int TRACES_MS = 3_600_000;

    /** For the whole daily call. After this time nothing new is begun; web hosts end long requests. */
    private const int DAILY_BUDGET_MS = 40_000;

    public function __construct(
        private MessageRepository $messages,
        private MailAttempts $attempts,
        private GoogleUpkeep $google,
        private CleanupTools $tools,
    ) {
    }

    /** After a page was sent. */
    public function run(MailSync $mailSync): void
    {
        if ($this->cleanUp()) {
            self::fails(fn () => $this->google->checkAfterProblem());
            $mailSync->run();
        }
    }

    /** For the daily call: the mailbox is emptied even when a visitor has just caused a cleanup. */
    public function runDaily(MailSync $mailSync): void
    {
        $deadline = $this->tools->clock->nowMs() + self::DAILY_BUDGET_MS;
        if ($this->cleanUp() || $this->wasJustDone()) {
            $this->tools->settings->set('cron_last_at', (string) $this->tools->clock->nowMs());
        }
        // Anybody can call this address, but not make the program ask Google all the time.
        if ($this->tools->lease->acquire('google_check', self::PAUSE_MS)) {
            self::fails(fn () => $this->google->checkConnection());
        }
        $mailSync->drain($deadline - $this->tools->clock->nowMs());
    }

    /**
     * Comes before the mails, which may take too much time or memory. No step depends on another.
     *
     * @return bool false when it is not due yet
     */
    private function cleanUp(): bool
    {
        if (!$this->tools->lease->acquire(self::JOB, self::MAX_DURATION_MS)) {
            return false;
        }
        $this->tools->unfinished->begin(self::JOB);
        $now = $this->tools->clock->nowMs();
        $failed = array_keys(array_filter([
            'messages' => fn () => $this->messages->deleteRetired(
                $now - $this->tools->settings->ttlHours() * 3_600_000,
                $now,
            ),
            'traces' => fn () => $this->tools->settings->deleteTracesBefore($now - self::TRACES_MS),
            'mail_attempts' => fn () => $this->attempts->deleteOld(),
            'google_accounts' => fn () => $this->google->removeDue(),
        ], self::fails(...)));
        $this->tools->settings->set('cleanup_last_at', (string) $this->tools->clock->nowMs());
        if ($failed === []) {
            $this->tools->problems->forget(ProblemLog::CLEANUP);
        } else {
            $this->tools->problems->remember(ProblemLog::CLEANUP, implode(',', $failed));
        }
        $this->tools->unfinished->end(self::JOB);
        $this->tools->lease->release(self::JOB, self::PAUSE_MS);

        return true;
    }

    /** It was not due, because a visitor has caused it within the pause; or is it still running or broken? */
    private function wasJustDone(): bool
    {
        $last = (int) $this->tools->settings->get('cleanup_last_at');

        return $last > $this->tools->clock->nowMs() - self::PAUSE_MS - self::MAX_DURATION_MS;
    }

    /** @param callable(): mixed $step */
    private static function fails(callable $step): bool
    {
        try {
            $step();

            return false;
        } catch (\Throwable $error) {
            error_log('Cleanup step failed: ' . ErrorSummary::of($error));

            return true;
        }
    }
}
