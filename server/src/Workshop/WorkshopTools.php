<?php

declare(strict_types=1);

namespace Malzimail\Workshop;

use Malzimail\Google\AccountRemoval;
use Malzimail\Settings\SettingsRepository;
use Malzimail\Support\Clock;

final readonly class WorkshopTools
{
    public function __construct(
        public SettingsRepository $settings,
        public AccountRemoval $accounts,
        public Clock $clock,
    ) {
    }
}
