<?php

declare(strict_types=1);

namespace Malzimail\Address;

use Malzimail\Google\AccountCreation;
use Malzimail\Google\CreationResult;
use Malzimail\Settings\SettingsRepository;
use Malzimail\Support\Clock;
use Malzimail\Workshop\Workshop;

/** Hands out one address per participant, with a Google account when Google is set up. */
final readonly class AddressIssuer
{
    private const int MAX_ATTEMPTS = 10;

    public function __construct(
        private AddressRepository $addresses,
        private AccountCreation $google,
        private SettingsRepository $settings,
        private Clock $clock,
    ) {
    }

    /** @return array<string, mixed> response body for the participant page */
    public function issue(?Workshop $workshop, string $domain): array
    {
        if ($workshop === null || !$workshop->isEnabled()) {
            throw new IssueRefused('invalid_token', 403);
        }
        $now = $this->clock->nowMs();
        if (!$workshop->isRunning($now)) {
            throw new IssueRefused('workshop_inactive', 403);
        }
        $this->checkLimits($workshop);
        // Never outlive the workshop.
        $expiresAt = min($now + $this->settings->ttlHours() * 3_600_000, $workshop->activeUntil());
        $withGoogle = $this->google->isWanted();
        $names = new NameGenerator();
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $name = $withGoogle ? $names->friendlyLogin() : $names->plainMailbox();
            $address = $name . '@' . $domain;
            if (!$this->addresses->issue($address, $now, $expiresAt, $workshop->token())) {
                continue;
            }
            $extra = $withGoogle ? $this->addGoogle($address, $name) : [];
            if ($extra !== null) {
                return ['address' => $address, 'expires_at' => $expiresAt, ...$extra];
            }
        }
        throw new IssueRefused('generation_failed', 500);
    }

    private function checkLimits(Workshop $workshop): void
    {
        $today = $this->clock->startOfTodayMs();
        $limit = $workshop->dailyCreateLimit();
        if ($limit > 0 && $this->addresses->countCreatedSince($workshop->token(), $today) >= $limit) {
            throw new IssueRefused('bot_limit_reached', 429, $limit);
        }
        $limit = $workshop->dailyUseLimit();
        if ($limit > 0 && $this->addresses->countUsedSince($workshop->token(), $today) >= $limit) {
            throw new IssueRefused('quota_reached', 429, $limit);
        }
    }

    /** @return array<string, mixed>|null null when the name is taken at Google */
    private function addGoogle(string $address, string $name): ?array
    {
        switch ($this->google->createFor($address, $name)) {
            case CreationResult::Created:
                return ['google' => ['login' => $address, 'password' => $name]];
            case CreationResult::LimitReached:
                return ['google_status' => 'limit'];
            case CreationResult::Failed:
                return ['google_status' => 'error'];
            case CreationResult::NameTaken:
                $this->addresses->delete($address);
                return null;
            case CreationResult::AddressEnded:
                throw new IssueRefused('workshop_inactive', 403);
        }
    }
}
