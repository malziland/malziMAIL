<?php

declare(strict_types=1);

namespace Malzimail\Status;

use Malzimail\App\Cleanup;
use Malzimail\App\Services;
use Malzimail\Google\GoogleHealth;
use Malzimail\Mail\MailProblem;
use Malzimail\Mail\MailSync;

/** The measured state of the instance. Every answer comes from stored results, none asks Google or the mail server. */
final readonly class SystemStatus
{
    /** The daily cron job with two hours to spare. */
    private const int LATE_MS = 93_600_000;

    public function __construct(private Services $services)
    {
    }

    /**
     * Can the saved access data be opened with the key in storage/config.php? Mails do not count: those from
     * before a change of the key stay unreadable, and entering the access data again would not help.
     */
    public function isEncryptionOk(): bool
    {
        return $this->services->mailbox->isPasswordReadable()
            && $this->services->google->isKeyReadable();
    }

    public function google(): GoogleState
    {
        return match (true) {
            !$this->services->google->isSetUp() => GoogleState::NotSetUp,
            !$this->services->google->isKeyReadable() => GoogleState::KeyUnreadable,
            $this->services->settings->get('google_account_domain') !== $this->services->mailbox->domain()
                => GoogleState::DomainMismatch,
            $this->googleProblem() !== null => GoogleState::Failing,
            $this->overdueAccounts() > 0 => GoogleState::Overdue,
            $this->lastCreationProblem()?->code === GoogleHealth::ACCOUNT_LIMIT => GoogleState::LimitReached,
            default => GoogleState::Ok,
        };
    }

    /**
     * @return Problem|null the latest one; its code is for example "delete 403" or "create no_answer".
     *                      A full account limit is none, because the access works.
     */
    public function googleProblem(): ?Problem
    {
        $create = $this->lastCreationProblem();
        $problems = array_filter([
            $this->services->problems->last(ProblemLog::GOOGLE_REMOVE),
            $this->services->problems->last(ProblemLog::GOOGLE_ACCESS),
            $create?->code === GoogleHealth::ACCOUNT_LIMIT ? null : $create,
        ], fn (?Problem $one): bool => $one !== null);
        usort($problems, fn (Problem $one, Problem $other): int => $other->at <=> $one->at);

        return $problems[0] ?? null;
    }

    private function lastCreationProblem(): ?Problem
    {
        return $this->services->problems->last(ProblemLog::GOOGLE_CREATE);
    }

    /** @return int accounts that should have been deleted long ago */
    public function overdueAccounts(): int
    {
        return $this->services->accounts->countOverdue($this->services->clock->nowMs());
    }

    public function cleanup(): CleanupState
    {
        $last = $this->lastCleanupAt();

        return match (true) {
            $this->services->unfinishedRuns()->wasAborted(Cleanup::JOB) => CleanupState::Aborted,
            $last === 0 => CleanupState::Never,
            $last < $this->services->clock->nowMs() - self::LATE_MS => CleanupState::Late,
            $this->cleanupProblem() !== null => CleanupState::Failing,
            default => CleanupState::Ok,
        };
    }

    /** @return Problem|null its code names the failed steps */
    public function cleanupProblem(): ?Problem
    {
        return $this->services->problems->last(ProblemLog::CLEANUP);
    }

    /** @return int 0 when there has been none yet */
    public function lastCleanupAt(): int
    {
        return (int) $this->services->settings->get('cleanup_last_at');
    }

    /** @return int end of the last complete daily run, 0 when there has been none yet */
    public function lastCronAt(): int
    {
        return (int) $this->services->settings->get('cron_last_at');
    }

    /** @return MailProblem|null null when the last collection worked */
    public function mailProblem(): ?MailProblem
    {
        if ($this->services->unfinishedRuns()->wasAborted(MailSync::JOB)) {
            return MailProblem::Aborted;
        }
        if (!$this->services->mailSync()->hasFailed()) {
            return null;
        }
        $code = $this->services->problems->last(ProblemLog::MAIL)->code ?? '';

        return MailProblem::tryFrom($code) ?? MailProblem::Server;
    }

    /** @return int 0 when no collection has worked yet */
    public function lastMailSyncAt(): int
    {
        return (int) $this->services->settings->get('mail_last_ok_at');
    }

    /** @return int mails that are tried again later, because storing them failed */
    public function stuckMails(): int
    {
        return $this->services->mailAttempts->countStuck();
    }

    /** @return int mails that were given up within the last two days */
    public function droppedMails(): int
    {
        return $this->services->problems->recentCount(ProblemLog::MAIL_DROPPED);
    }

    /** @return bool true when not even the daily call has collected mails for more than a day */
    public function isMailLate(): bool
    {
        return $this->lastCronAt() - $this->lastMailSyncAt() > self::LATE_MS;
    }
}
