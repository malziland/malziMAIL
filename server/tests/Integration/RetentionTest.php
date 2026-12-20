<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\App\Config;
use Malzimail\Security\Cipher;
use Malzimail\Tests\WebTestCase;

/** What is stored, how it is protected, and when it has to be gone. */
final class RetentionTest extends WebTestCase
{
    private const int HOUR_MS = 3_600_000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        $link = self::access('', $this->startWorkshop());
        $address = self::data($this->call('/api/address', ['x' => '1'], $link))['address'];
        self::assertIsString($address);
        $this->clock->now += 10_000;
        $this->imap->mails = [1 => "To: $address\r\nFrom: s@y.test\r\nSubject: Code\r\n\r\nText"];
        $this->services()->mailSync()->run();
        self::assertSame(1, $this->storedMails());
    }

    public function testStoppingDeletesAllMailsAtOnce(): void
    {
        $this->services()->workshop()->stop();
        self::assertSame(0, $this->storedMails());
    }

    public function testOldMailsGoEvenWhenTheirAddressIsStillValid(): void
    {
        $this->database->execute('UPDATE addresses SET expires_at = ?', [$this->clock->now + 1000 * self::HOUR_MS]);
        $this->clock->now += 48 * self::HOUR_MS;
        $this->call('/cron');
        self::assertSame(1, $this->storedMails());
        $this->clock->now += 600_001;
        $this->call('/cron');
        self::assertSame(0, $this->storedMails());
    }

    public function testNetworkAddressesOfFailedLoginsAreDeletedAfterAnHour(): void
    {
        $guards = "SELECT COUNT(*) FROM settings WHERE name LIKE 'loginguard:%'";
        $this->services()->settings->set('loginguard:192.0.2.7', '1:0');
        $this->clock->now += self::HOUR_MS;
        $this->call('/cron');
        self::assertSame(1, $this->database->number($guards));
        $this->clock->now += 600_001;
        $this->call('/cron');
        self::assertSame(0, $this->database->number($guards));
        self::assertSame('x.test', $this->services()->settings->get('google_account_domain'));
    }

    public function testEverySecretIsReadableOnlyForItsOwnPurpose(): void
    {
        $stored = [
            'mail' => 'SELECT subject FROM messages',
            'mailbox' => "SELECT value FROM settings WHERE name = 'mail_password_enc'",
            'google' => "SELECT value FROM settings WHERE name = 'google_sa_key_enc'",
        ];
        $key = Config::load($this->storage . '/config.php')->key ?? '';
        foreach ($stored as $purpose => $sql) {
            $secret = (string) array_first($this->database->row($sql) ?? []);
            self::assertNotSame('', $secret);
            foreach (array_keys($stored) as $reader) {
                $canRead = (new Cipher($key, $reader))->canRead($secret);
                self::assertSame($reader === $purpose, $canRead, "$reader reads $purpose");
            }
        }
    }

    private function storedMails(): int
    {
        return $this->database->number('SELECT COUNT(*) FROM messages');
    }
}
