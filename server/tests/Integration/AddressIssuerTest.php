<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Address\AddressRepository;
use Malzimail\Address\IssueRefused;
use Malzimail\App\Config;
use Malzimail\App\Outside;
use Malzimail\App\Services;
use Malzimail\Http\HttpResult;
use Malzimail\Security\Cipher;
use Malzimail\Settings\SettingsRepository;
use Malzimail\Tests\DatabaseTestCase;
use Malzimail\Tests\FakeHttp;
use Malzimail\Tests\FixedClock;
use Malzimail\Workshop\WorkshopRepository;

final class AddressIssuerTest extends DatabaseTestCase
{
    private FixedClock $clock;

    private WorkshopRepository $workshops;

    private AddressRepository $addresses;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clock = new FixedClock();
        $this->workshops = new WorkshopRepository($this->database);
        $this->addresses = new AddressRepository($this->database);
        $this->workshops->start('kurs', 'Kurs', $this->clock->now);
    }

    public function testPlainAddressWithoutGoogle(): void
    {
        $result = $this->issue(new FakeHttp());
        self::assertIsString($result['address']);
        self::assertMatchesRegularExpression('/^ws-[a-z2-9]{8}@x\.test$/', $result['address']);
        self::assertSame($this->clock->now + 48 * 3_600_000, $result['expires_at']);
        self::assertArrayNotHasKey('google', $result);
        self::assertArrayNotHasKey('google_status', $result);
    }

    public function testGoogleAccountIsCreatedAndStoredEncrypted(): void
    {
        $this->setUpGoogle();
        $http = new FakeHttp();
        $result = $this->issue($http);
        self::assertIsArray($result['google']);
        self::assertIsString($result['google']['password']);
        self::assertSame($result['address'], $result['google']['login']);
        self::assertSame($result['google']['password'] . '@x.test', $result['google']['login']);
        self::assertSame('POST', $http->calls[0][0]);
        // Participants must not be asked for a new password in the middle of the workshop.
        self::assertStringContainsString('"changePasswordAtNextLogin":false', $http->calls[0][2]);
        $row = $this->database->row('SELECT google_password_enc FROM addresses');
        self::assertStringStartsWith('ENC2:', (string) ($row['google_password_enc'] ?? ''));
    }

    public function testNameTakenAtGoogleLeadsToANewName(): void
    {
        $this->setUpGoogle();
        $http = new FakeHttp(['POST' => [new HttpResult(409, '{}'), new HttpResult(200, '{}')]]);
        self::assertArrayHasKey('google', $this->issue($http));
        self::assertSame(1, $this->database->number('SELECT COUNT(*) FROM addresses'));
    }

    public function testGoogleProblemsKeepTheMailAddress(): void
    {
        $this->setUpGoogle();
        $limit = new FakeHttp(['POST' => [new HttpResult(412, '{"message":"user limit exceeded"}')]]);
        self::assertSame('limit', $this->quietly(fn () => $this->issue($limit))['google_status']);
        $error = new FakeHttp(['POST' => [new HttpResult(500, '{"message":"backend"}')]]);
        self::assertSame(0, $this->addresses->countGoogle());
        self::assertSame('error', $this->quietly(fn () => $this->issue($error))['google_status']);
    }

    public function testRefusals(): void
    {
        self::assertSame(['invalid_token', 403], $this->refusal('unknown'));
        $this->database->execute('UPDATE workshops SET daily_gen_limit = 1');
        $this->issue(new FakeHttp());
        self::assertSame(['bot_limit_reached', 429], $this->refusal('kurs'));
        $this->database->execute('UPDATE workshops SET daily_gen_limit = NULL, daily_used_limit = 1');
        $this->database->execute('UPDATE addresses SET first_mail_at = ?', [$this->clock->now]);
        self::assertSame(['quota_reached', 429], $this->refusal('kurs'));
        $this->workshops->stopAll();
        self::assertSame(['workshop_inactive', 403], $this->refusal('kurs'));
    }

    /** @return array{string, int} */
    private function refusal(string $token): array
    {
        try {
            $this->issue(new FakeHttp(), $token);
        } catch (IssueRefused $refused) {
            return [$refused->reason, $refused->status];
        }
        self::fail('An address was issued.');
    }

    /** @return array<string, mixed> */
    private function issue(FakeHttp $http, string $token = 'kurs'): array
    {
        $config = new Config(['host' => '', 'name' => '', 'user' => '', 'password' => ''], str_repeat('k', 32));
        $services = new Services($config, $this->database, new Outside($http, clock: $this->clock));

        return $services->issuer()->issue($this->workshops->find($token), 'x.test');
    }

    private function cipher(): Cipher
    {
        return new Cipher(str_repeat('k', 32), 'google');
    }

    private function setUpGoogle(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        self::assertNotFalse($key);
        openssl_pkey_export($key, $pem);
        $json = json_encode(['client_email' => 'robot@x.test', 'private_key' => $pem], JSON_THROW_ON_ERROR);
        $settings = new SettingsRepository($this->database, $this->clock);
        $settings->set('google_sa_key_enc', $this->cipher()->encrypt($json));
        $settings->set('google_admin_subject', 'admin@x.test');
        $settings->set('google_account_domain', 'x.test');
    }
}
