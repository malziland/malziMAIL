<?php

declare(strict_types=1);

namespace Malzimail\Configuration;

use Malzimail\App\Services;

/** Addresses and accounts of a running workshop belong to the domain they were created with. */
final readonly class RunningWorkshop
{
    public function __construct(private Services $services)
    {
    }

    public function refuseChange(string $saved, string $new): void
    {
        $isRunning = $this->services->workshop()->current()?->isRunning($this->services->clock->nowMs()) ?? false;
        if ($isRunning && $saved !== $new) {
            throw new InvalidInput('Gerade läuft ein Workshop. Stoppe ihn zuerst, sonst verlieren die '
                . 'Teilnehmer:innen ihre Adressen.');
        }
    }
}
