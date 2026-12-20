<?php

declare(strict_types=1);

namespace Malzimail\Google;

use Malzimail\Status\Problem;
use Malzimail\Status\ProblemLog;
use Malzimail\Support\Clock;

/** Remembers problems with Google, and forgets them as soon as something proves that they are over. */
final readonly class GoogleHealth
{
    public const string ACCOUNT_LIMIT = 'account_limit';

    private const int DAY_MS = 86_400_000;

    public function __construct(private ProblemLog $problems, private Clock $clock)
    {
    }

    /** @param string $area one of the GOOGLE_ areas of the problem log */
    public function failed(string $area, string $code): void
    {
        $this->problems->remember($area, $code);
    }

    /** An account was created or deleted: access and rights are fine, and after a deletion there is room again. */
    public function changeWorked(): void
    {
        $this->problems->forget(ProblemLog::GOOGLE_CREATE);
        $this->problems->forget(ProblemLog::GOOGLE_ACCESS);
    }

    /** Google has answered a reading request. That does not prove the right to create accounts. */
    public function connectionWorked(): void
    {
        $this->problems->forget(ProblemLog::GOOGLE_ACCESS);
        $create = $this->problems->last(ProblemLog::GOOGLE_CREATE);
        if ($create !== null && !$this->isLasting($create)) {
            $this->problems->forget(ProblemLog::GOOGLE_CREATE);
        }
    }

    /** Nothing that should be deleted is left because of a failure. */
    public function removalWorked(): void
    {
        $this->problems->forget(ProblemLog::GOOGLE_REMOVE);
    }

    /** Is there a problem that a connection test could clear up? */
    public function isInDoubt(): bool
    {
        $create = $this->problems->last(ProblemLog::GOOGLE_CREATE);

        return $this->problems->last(ProblemLog::GOOGLE_ACCESS) !== null
            || ($create !== null && !$this->isLasting($create));
    }

    /** A refused creation stays a problem until a change works, a full account limit for one day at most. */
    private function isLasting(Problem $create): bool
    {
        return $create->code === self::ACCOUNT_LIMIT
            ? $create->at > $this->clock->nowMs() - self::DAY_MS
            : preg_match('/^create 4(?!08|09)/', $create->code) === 1;
    }
}
