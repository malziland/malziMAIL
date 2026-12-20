<?php

declare(strict_types=1);

namespace Malzimail\Google;

use Malzimail\Status\ProblemLog;
use Malzimail\Support\Clock;

/** Creates the Google account for an address. Whatever happens, the address itself stays usable. */
final class AccountCreation
{
    private ?GoogleDirectory $directory = null;

    public function __construct(
        private readonly GoogleAccounts $google,
        private readonly AccountRegistry $registry,
        private readonly GoogleHealth $health,
        private readonly Clock $clock,
    ) {
    }

    public function isWanted(): bool
    {
        return $this->google->isSetUp();
    }

    /** The password equals the name, so participants only have to type one word. */
    public function createFor(string $address, string $name): CreationResult
    {
        try {
            $this->directory ??= $this->google->directory();
            // Login and mail address are the same thing for participants.
            if ($address !== $name . '@' . $this->directory->domain()) {
                throw new GoogleFailure('domain_mismatch');
            }
            $this->directory->signIn();
        } catch (GoogleFailure $failure) {
            return $this->failed($failure);
        }
        $this->registry->reserve($address, $address, $this->clock->nowMs());
        try {
            $this->create($this->directory, $address, $name);
        } catch (GoogleFailure $failure) {
            // Otherwise the account may exist: it stays reserved, and the cleanup looks after it.
            if (!$failure->isOutcomeUnknown()) {
                $this->registry->release($address);
            }
            return $failure->nameIsTaken() ? CreationResult::NameTaken : $this->failed($failure);
        }
        if (!$this->registry->confirm($address, $this->google->encrypt($name), $this->clock->nowMs())) {
            $this->undo($this->directory, $address);
            return CreationResult::AddressEnded;
        }
        $this->health->changeWorked();

        return CreationResult::Created;
    }

    /** @throws GoogleFailure also when it stays open whose account it is */
    private function create(GoogleDirectory $directory, string $address, string $name): void
    {
        $notBefore = new Account($address, $address, $this->clock->nowMs())->notBefore();
        try {
            $directory->createUser($address, $name);
        } catch (GoogleFailure $failure) {
            if (!$failure->mayBeOurs()) {
                throw $failure;
            }
            // An earlier try has worked after all, or somebody else has this name.
            try {
                $isOurs = $directory->isOwnAccount($address, $notBefore);
            } catch (GoogleFailure) {
                throw $failure;
            }
            if ($isOurs !== true) {
                throw $isOurs === false ? $failure->asForeign() : $failure;
            }
        }
    }

    private function failed(GoogleFailure $failure): CreationResult
    {
        $isLimit = $failure->accountLimitReached();
        $code = $isLimit ? GoogleHealth::ACCOUNT_LIMIT : $failure->code();
        $this->health->failed(ProblemLog::GOOGLE_CREATE, $code);

        return $isLimit ? CreationResult::LimitReached : CreationResult::Failed;
    }

    /** The workshop was stopped while Google was working. When this fails too, the cleanup goes on. */
    private function undo(GoogleDirectory $directory, string $address): void
    {
        try {
            if ($directory->deleteUser($address)) {
                $this->registry->release($address);
            }
        } catch (GoogleFailure $failure) {
            $this->health->failed(ProblemLog::GOOGLE_REMOVE, $failure->code());
        }
    }
}
