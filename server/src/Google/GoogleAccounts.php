<?php

declare(strict_types=1);

namespace Malzimail\Google;

use Malzimail\Address\AddressRepository;
use Malzimail\Security\Cipher;
use Malzimail\Security\Unreadable;
use Malzimail\Settings\SettingsRepository;

/** The saved access to Google and the number of accounts. */
final readonly class GoogleAccounts
{
    private const int DEFAULT_ACCOUNT_LIMIT = 50;

    public function __construct(
        private SettingsRepository $settings,
        private AddressRepository $addresses,
        private Cipher $cipher,
        private GoogleDirectoryFactory $directories,
    ) {
    }

    /** A saved but unusable key still counts: that is a failure and not "without Google". */
    public function isSetUp(): bool
    {
        return $this->settings->get('google_sa_key_enc') !== '';
    }

    public function isKeyReadable(): bool
    {
        return $this->cipher->canRead($this->settings->get('google_sa_key_enc'));
    }

    /** @throws GoogleFailure when the saved access is incomplete or unreadable */
    public function directory(): GoogleDirectory
    {
        try {
            $key = $this->cipher->reveal($this->settings->get('google_sa_key_enc'));
        } catch (Unreadable) {
            throw new GoogleFailure('google_key_unreadable');
        }
        $config = GoogleConfig::create(
            $key,
            $this->settings->get('google_admin_subject'),
            $this->settings->get('google_account_domain'),
        );

        return $this->directories->create($config ?? throw new GoogleFailure('google_access_incomplete'));
    }

    public function encrypt(#[\SensitiveParameter] string $password): string
    {
        return $this->cipher->encrypt($password);
    }

    /** @return array{active: int, limit: int, free: int} */
    public function stats(): array
    {
        $active = $this->addresses->countGoogle();
        $stored = (int) $this->settings->get('google_account_limit');
        $limit = $stored > 0 ? $stored : self::DEFAULT_ACCOUNT_LIMIT;

        return ['active' => $active, 'limit' => $limit, 'free' => max(0, $limit - $active)];
    }
}
