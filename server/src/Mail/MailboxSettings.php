<?php

declare(strict_types=1);

namespace Malzimail\Mail;

use Malzimail\Security\Cipher;
use Malzimail\Settings\SettingsRepository;

/** Access data of the catch-all mailbox. The password is encrypted at rest. */
final readonly class MailboxSettings
{
    public function __construct(
        private SettingsRepository $settings,
        private Cipher $cipher,
        private ImapConnector $connector,
    ) {
    }

    public function domain(): string
    {
        return $this->settings->get('mail_domain');
    }

    public function isComplete(): bool
    {
        return $this->settings->get('mail_password_enc') !== '';
    }

    public function open(): ImapMailbox
    {
        return $this->connect(
            $this->settings->get('mail_host'),
            $this->settings->get('mail_user'),
            $this->cipher->reveal($this->settings->get('mail_password_enc')),
        );
    }

    public function isPasswordReadable(): bool
    {
        return $this->cipher->canRead($this->settings->get('mail_password_enc'));
    }

    /**
     * @return string empty for any other mailbox, so the saved password never reaches another server,
     *                and empty when it can no longer be read
     */
    public function savedPassword(string $host, string $user): string
    {
        $isSame = $host === $this->settings->get('mail_host') && $user === $this->settings->get('mail_user');

        return $isSame && $this->isPasswordReadable()
            ? $this->cipher->decrypt($this->settings->get('mail_password_enc'))
            : '';
    }

    /** Saves only after a successful login. */
    public function testAndSave(
        string $domain,
        string $host,
        string $user,
        #[\SensitiveParameter] string $password,
    ): void {
        $this->connect($host, $user, $password);
        $this->settings->set('mail_domain', $domain);
        $this->settings->set('mail_host', $host);
        $this->settings->set('mail_user', $user);
        $this->settings->set('mail_password_enc', $this->cipher->encrypt($password));
    }

    private function connect(string $host, string $user, #[\SensitiveParameter] string $password): ImapMailbox
    {
        $mailbox = new ImapMailbox($this->connector->connect($host));
        $mailbox->open($user, $password);

        return $mailbox;
    }
}
