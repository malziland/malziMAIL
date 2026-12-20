<?php

declare(strict_types=1);

namespace Malzimail\Status;

use Malzimail\Settings\SettingsRepository;
use Malzimail\Support\Clock;

/**
 * Notices background jobs that never reach their end. Running out of memory or time ends the
 * program without any chance to report it, so the start is stored and removed at the end.
 */
final readonly class UnfinishedRuns
{
    /** Longer than any job takes. */
    private const int LONG_OVER_MS = 300_000;

    public function __construct(private SettingsRepository $settings, private Clock $clock)
    {
    }

    /** The first unfinished start stays, otherwise every new one would hide it. */
    public function begin(string $job): void
    {
        if ($this->settings->get('unfinished:' . $job) === '') {
            $this->settings->set('unfinished:' . $job, (string) $this->clock->nowMs());
        }
    }

    public function end(string $job): void
    {
        $this->settings->delete('unfinished:' . $job);
    }

    public function wasAborted(string $job): bool
    {
        $begun = (int) $this->settings->get('unfinished:' . $job);

        return $begun > 0 && $this->clock->nowMs() - $begun > self::LONG_OVER_MS;
    }
}
