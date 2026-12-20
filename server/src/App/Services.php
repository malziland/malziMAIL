<?php

declare(strict_types=1);

namespace Malzimail\App;

use Malzimail\Address\AddressIssuer;
use Malzimail\Address\AddressRepository;
use Malzimail\Database\Database;
use Malzimail\Google\AccountCreation;
use Malzimail\Google\AccountRegistry;
use Malzimail\Google\AccountRemoval;
use Malzimail\Google\GoogleAccounts;
use Malzimail\Google\GoogleDirectoryFactory;
use Malzimail\Google\GoogleHealth;
use Malzimail\Google\GoogleUpkeep;
use Malzimail\Mail\MailAttempts;
use Malzimail\Mail\MailboxSettings;
use Malzimail\Mail\MailDelivery;
use Malzimail\Mail\MailSync;
use Malzimail\Mail\MessageRepository;
use Malzimail\Mail\SyncTools;
use Malzimail\Security\Cipher;
use Malzimail\Settings\SettingsRepository;
use Malzimail\Status\ProblemLog;
use Malzimail\Status\SystemStatus;
use Malzimail\Status\UnfinishedRuns;
use Malzimail\Support\Clock;
use Malzimail\Support\Lease;
use Malzimail\Workshop\WorkshopControl;
use Malzimail\Workshop\WorkshopRepository;
use Malzimail\Workshop\WorkshopTools;

/** Wires the objects together. The only place that knows how they are built. */
final readonly class Services
{
    public Clock $clock;

    public SettingsRepository $settings;

    public AddressRepository $addresses;

    public WorkshopRepository $workshops;

    public MessageRepository $messages;

    public GoogleAccounts $google;

    public AccountRegistry $accounts;

    public MailAttempts $mailAttempts;

    public ProblemLog $problems;

    public MailboxSettings $mailbox;

    public Cipher $googleCipher;

    public function __construct(
        private Config $config,
        private Database $database,
        public Outside $outside,
    ) {
        $this->clock = $outside->clock;
        $this->settings = new SettingsRepository($database, $this->clock);
        $this->addresses = new AddressRepository($database);
        $this->workshops = new WorkshopRepository($database);
        $this->messages = new MessageRepository($database, new Cipher($config->key, 'mail'));
        $this->accounts = new AccountRegistry($database);
        $this->mailAttempts = new MailAttempts($database, $this->settings, $this->clock);
        $this->problems = new ProblemLog($this->settings, $this->clock);
        $this->googleCipher = new Cipher($config->key, 'google');
        $this->google = new GoogleAccounts(
            $this->settings,
            $this->addresses,
            $this->googleCipher,
            new GoogleDirectoryFactory($outside->http, $this->clock),
        );
        $this->mailbox = new MailboxSettings(
            $this->settings,
            new Cipher($config->key, 'mailbox'),
            $outside->imap,
        );
    }

    /** Proof that a browser belongs to the admin or to the person doing the setup. */
    public function signature(string $purpose, string $value): string
    {
        return hash_hmac('sha256', $purpose . ':' . $value, $this->config->key);
    }

    public function issuer(): AddressIssuer
    {
        $creation = new AccountCreation($this->google, $this->accounts, $this->googleHealth(), $this->clock);

        return new AddressIssuer($this->addresses, $creation, $this->settings, $this->clock);
    }

    public function workshop(): WorkshopControl
    {
        $tools = new WorkshopTools($this->settings, $this->removal(), $this->clock);

        return new WorkshopControl($this->workshops, $this->addresses, $this->messages, $tools);
    }

    public function mailSync(): MailSync
    {
        $tools = new SyncTools($this->settings, $this->problems, $this->lease(), $this->clock);
        $delivery = new MailDelivery($this->addresses, $this->workshops, $this->messages, $this->clock);

        return new MailSync($this->mailbox, $delivery, $this->mailAttempts, $tools);
    }

    public function cleanup(): Cleanup
    {
        $tools = new CleanupTools($this->settings, $this->problems, $this->lease(), $this->clock);

        $google = new GoogleUpkeep($this->removal(), $this->google, $this->googleHealth());

        return new Cleanup($this->messages, $this->mailAttempts, $google, $tools);
    }

    /** What really works at the moment, for the system check. */
    public function status(): SystemStatus
    {
        return new SystemStatus($this);
    }

    public function unfinishedRuns(): UnfinishedRuns
    {
        return new UnfinishedRuns($this->settings, $this->clock);
    }

    private function removal(): AccountRemoval
    {
        return new AccountRemoval($this->google, $this->accounts, $this->googleHealth(), $this->clock);
    }

    private function googleHealth(): GoogleHealth
    {
        return new GoogleHealth($this->problems, $this->clock);
    }

    private function lease(): Lease
    {
        return new Lease($this->database, $this->clock);
    }
}
