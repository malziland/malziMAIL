<?php

declare(strict_types=1);

namespace Malzimail\Participant;

use Malzimail\App\Services;
use Malzimail\Security\Cipher;

/**
 * Recognises a request for an address that is sent again because its answer got lost. It
 * gets the same answer, not a second address and account. The browser chooses a random
 * number per attempt; only with it can the remembered answer be found and read.
 */
final readonly class AddressAttempt
{
    /** Longer than creating an account may take. A crashed request blocks its attempt no longer than that. */
    private const int BUSY_MS = 120_000;

    private string $name;

    private Cipher $cipher;

    public function __construct(private Services $services, private string $number, string $token)
    {
        $this->name = 'attempt:' . $services->signature('attempt', "$number:$token");
        $this->cipher = new Cipher($services->signature('attempt-answer', "$number:$token"), 'attempt');
    }

    /**
     * @param callable(): array<string, mixed> $issue
     * @return array<string, mixed>
     */
    public function once(callable $issue): array
    {
        if (preg_match('/^[0-9a-f]{32}$/D', $this->number) !== 1) {
            return $issue();
        }
        $settings = $this->services->settings;
        $known = $this->answer();
        if ($known !== null) {
            return $known;
        }
        if (!$settings->countUp($this->name, 1, self::BUSY_MS)) {
            throw new ApiError('busy', 503);
        }
        try {
            $answer = $issue();
            $settings->set($this->name . ':answer', $this->cipher->encrypt(json_encode($answer, JSON_THROW_ON_ERROR)));

            return $answer;
        } catch (\Throwable $error) {
            $settings->delete($this->name);
            throw $error;
        }
    }

    /** @return array<string, mixed>|null null when there is none, or when its address has ended */
    private function answer(): ?array
    {
        $answer = json_decode($this->cipher->decrypt($this->services->settings->get($this->name . ':answer')), true);
        if (!is_array($answer) || !is_string($answer['address'] ?? null)) {
            return null;
        }
        $address = $this->services->addresses->find($answer['address']);

        /** @var array<string, mixed> $answer */
        return $address?->isActive($this->services->clock->nowMs()) === true ? $answer : null;
    }
}
