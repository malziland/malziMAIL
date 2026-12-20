<?php

declare(strict_types=1);

namespace Malzimail\Google;

use Malzimail\Status\ProblemLog;
use Malzimail\Support\Clock;

/** Deletes accounts at Google. Every result is stored at once, so an interruption loses nothing. */
final readonly class AccountRemoval
{
    /** Web hosts end long requests; the rest is deleted by the next cleanup. */
    private const int STOP_BUDGET_MS = 40_000;
    private const int CLEANUP_BUDGET_MS = 20_000;
    private const int PER_CLEANUP = 50;

    public function __construct(
        private GoogleAccounts $google,
        private AccountRegistry $registry,
        private GoogleHealth $health,
        private Clock $clock,
    ) {
    }

    /** When a workshop is stopped. */
    public function removeAll(): RemovalResult
    {
        return $this->remove($this->registry->all(), self::STOP_BUDGET_MS);
    }

    /** In the background: what has expired, was left over or stayed unclear. */
    public function removeDue(): RemovalResult
    {
        return $this->remove($this->registry->due($this->clock->nowMs(), self::PER_CLEANUP), self::CLEANUP_BUDGET_MS);
    }

    /** @param list<Account> $accounts */
    private function remove(array $accounts, int $budgetMs): RemovalResult
    {
        if ($accounts === []) {
            $this->health->removalWorked();
            return new RemovalResult(0, 0, false, hasAsked: false);
        }
        $deadline = $this->clock->nowMs() + $budgetMs;
        try {
            $directory = $this->google->directory();
            $directory->signIn();
        } catch (GoogleFailure $failure) {
            $this->health->failed(ProblemLog::GOOGLE_REMOVE, $failure->code());
            return new RemovalResult(0, count($accounts), true);
        }
        $outcomes = [];
        $failures = [];
        foreach ($accounts as $account) {
            if ($this->clock->nowMs() >= $deadline) {
                break;
            }
            try {
                $outcomes[] = $this->removeOne($directory, $account);
            } catch (GoogleFailure $failure) {
                $failures[] = $failure->code();
            }
        }
        if (in_array(RemovalOutcome::Deleted, $outcomes, true)) {
            $this->health->changeWorked();
        }
        if ($failures !== []) {
            $this->health->failed(ProblemLog::GOOGLE_REMOVE, $failures[0]);
        } else {
            $this->health->removalWorked();
            $this->health->connectionWorked();
        }
        $finished = count(array_filter($outcomes, fn (RemovalOutcome $one) => $one !== RemovalOutcome::Unclear));
        $foreign = count(array_filter($outcomes, fn (RemovalOutcome $one) => $one === RemovalOutcome::NotOurs));

        return new RemovalResult($finished - $foreign, count($accounts) - $finished, false);
    }

    private function removeOne(GoogleDirectory $directory, Account $account): RemovalOutcome
    {
        $this->registry->markTried($account->address, $this->clock->nowMs());
        if ($account->unsettledSince !== null) {
            $isOurs = $directory->isOwnAccount($account->login, $account->notBefore());
            if ($isOurs === null && !$account->isSettled($this->clock->nowMs())) {
                return RemovalOutcome::Unclear;
            }
            if ($isOurs !== true) {
                error_log($isOurs === null
                    ? 'A requested Google account was never created.'
                    : 'A Google account is kept, it was not created by this service.');
                $this->registry->release($account->address);
                return RemovalOutcome::NotOurs;
            }
        }
        $directory->deleteUser($account->login);
        $this->registry->release($account->address);

        return RemovalOutcome::Deleted;
    }
}
