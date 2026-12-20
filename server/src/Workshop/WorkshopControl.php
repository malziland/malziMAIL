<?php

declare(strict_types=1);

namespace Malzimail\Workshop;

use Malzimail\Address\AddressRepository;
use Malzimail\Address\NameGenerator;
use Malzimail\Mail\MessageRepository;
use Malzimail\Settings\SettingsRepository;
use Malzimail\Support\Clock;

/** Starts and stops the one workshop of this instance. */
final readonly class WorkshopControl
{
    private const int MAX_ATTEMPTS = 10;

    public function __construct(
        private WorkshopRepository $workshops,
        private AddressRepository $addresses,
        private MessageRepository $messages,
        private WorkshopTools $tools,
    ) {
    }

    public function current(): ?Workshop
    {
        $token = $this->tools->settings->get('default_workshop_token');

        return $token === '' ? null : $this->workshops->find($token);
    }

    /** Creates a new link. While a workshop is running nothing changes: its participants keep theirs. */
    public function start(): void
    {
        $this->workshops->exclusively(function (): void {
            if ($this->current()?->isRunning($this->tools->clock->nowMs()) !== true) {
                $this->startNew();
            }
        });
    }

    private function startNew(): void
    {
        $this->workshops->stopAll();
        $names = new NameGenerator();
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $token = $names->linkToken();
            if ($this->workshops->start($token, 'malziMAIL', $this->tools->clock->nowMs())) {
                $this->tools->settings->set('default_workshop_token', $token);
                return;
            }
        }
        throw new \RuntimeException('No free workshop link found.');
    }

    /**
     * Link and mailboxes go first, so stopping works even when Google is down.
     * Accounts that could not be deleted are removed by the next cleanup.
     */
    public function stop(): StopResult
    {
        $reset = $this->workshops->exclusively(function (): int {
            $this->workshops->stopAll();
            $reset = $this->addresses->retireActive($this->tools->clock->nowMs());
            $this->messages->deleteAll();
            $this->tools->settings->deleteAttempts();

            return $reset;
        });

        return new StopResult($reset, $this->tools->accounts->removeAll());
    }
}
