<?php

declare(strict_types=1);

namespace Malzimail\App;

use Malzimail\Settings\SettingsRepository;
use Malzimail\Status\ProblemLog;
use Malzimail\Status\UnfinishedRuns;
use Malzimail\Support\Clock;
use Malzimail\Support\Lease;

final readonly class CleanupTools
{
    public UnfinishedRuns $unfinished;

    public function __construct(
        public SettingsRepository $settings,
        public ProblemLog $problems,
        public Lease $lease,
        public Clock $clock,
    ) {
        $this->unfinished = new UnfinishedRuns($settings, $clock);
    }
}
