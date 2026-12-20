<?php

declare(strict_types=1);

namespace Malzimail\Status;

use Malzimail\Settings\SettingsRepository;
use Malzimail\Support\Clock;

/** Keeps the last problem of every area until the same thing works again. */
final readonly class ProblemLog
{
    public const string GOOGLE_CREATE = 'google_create';
    public const string GOOGLE_REMOVE = 'google_remove';

    /** Result of the regular connection test. */
    public const string GOOGLE_ACCESS = 'google_access';

    public const string CLEANUP = 'cleanup';
    public const string MAIL = 'mail';

    /** Its code is the number of mails. */
    public const string MAIL_DROPPED = 'mail_dropped';

    /** As long as mails are kept; after that nobody misses one any more. */
    private const int RECENT_MS = 172_800_000;

    public function __construct(private SettingsRepository $settings, private Clock $clock)
    {
    }

    /** @param string $code short and technical; never an address or any other personal data */
    public function remember(string $area, string $code): void
    {
        error_log("Problem with $area: $code");
        $this->settings->set('problem:' . $area, $this->clock->nowMs() . ' ' . $code);
    }

    public function forget(string $area): void
    {
        if ($this->settings->get('problem:' . $area) !== '') {
            $this->settings->delete('problem:' . $area);
        }
    }

    /** @return int for areas that count something: the number, 0 when the last time was long ago */
    public function recentCount(string $area): int
    {
        $last = $this->last($area);

        return $last !== null && $last->at > $this->clock->nowMs() - self::RECENT_MS ? (int) $last->code : 0;
    }

    public function last(string $area): ?Problem
    {
        $parts = explode(' ', $this->settings->get('problem:' . $area), 2);

        return isset($parts[1]) ? new Problem($parts[1], (int) $parts[0]) : null;
    }
}
