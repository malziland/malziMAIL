<?php

declare(strict_types=1);

namespace Malzimail\Google;

use Malzimail\Status\ProblemLog;

/** The Google part of the background work of one request. */
final class GoogleUpkeep
{
    private bool $hasAsked = false;

    public function __construct(
        private readonly AccountRemoval $removal,
        private readonly GoogleAccounts $google,
        private readonly GoogleHealth $health,
    ) {
    }

    public function removeDue(): void
    {
        $this->hasAsked = $this->removal->removeDue()->hasAsked;
    }

    /** Once a day: otherwise a withdrawn key would only be noticed in the next workshop. */
    public function checkConnection(): void
    {
        // Deleting accounts has already shown whether Google can be reached. Asking twice costs time.
        if ($this->hasAsked || !$this->google->isSetUp()) {
            return;
        }
        try {
            $test = $this->google->directory()->testConnection();
        } catch (GoogleFailure $failure) {
            $this->health->failed(ProblemLog::GOOGLE_ACCESS, $failure->code());
            return;
        }
        if ($test->ok) {
            $this->health->connectionWorked();
        } else {
            $this->health->failed(ProblemLog::GOOGLE_ACCESS, $test->step . ' ' . $test->status);
        }
    }

    /** More often while something seems to be wrong, so that a short failure does not stay on display. */
    public function checkAfterProblem(): void
    {
        if ($this->health->isInDoubt()) {
            $this->checkConnection();
        }
    }
}
