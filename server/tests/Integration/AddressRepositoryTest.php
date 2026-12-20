<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Address\AddressRepository;
use Malzimail\Database\Migrator;
use Malzimail\Google\Account;
use Malzimail\Google\AccountRegistry;
use Malzimail\Tests\DatabaseTestCase;

final class AddressRepositoryTest extends DatabaseTestCase
{
    private AddressRepository $addresses;

    protected function setUp(): void
    {
        parent::setUp();
        $this->addresses = new AddressRepository($this->database);
    }

    public function testMigrationsRunOnlyOnce(): void
    {
        self::assertSame([], (new Migrator($this->database, dirname(__DIR__, 2) . '/migrations'))->migrate());
    }

    public function testAnAddressIsIssuedOnlyOnce(): void
    {
        self::assertTrue($this->addresses->insert('a@x.test', 1000, 5000, 'kurs'));
        self::assertFalse($this->addresses->insert('a@x.test', 2000, 9000, 'other'));
        $address = $this->addresses->find('a@x.test');
        self::assertNotNull($address);
        self::assertSame(5000, $address->expiresAt);
        self::assertTrue($address->belongsTo('kurs'));
        self::assertFalse($address->belongsTo('other'));
        self::assertFalse($address->belongsTo(''));
        self::assertTrue($address->isActive(4999));
        self::assertFalse($address->isActive(5000));
    }

    public function testOtherInsertErrorsAreNotHidden(): void
    {
        $this->expectException(\PDOException::class);
        $this->addresses->insert(str_repeat('a', 300), 1000, 5000, 'kurs');
    }

    public function testRetiringKeepsTheGoogleLoginForTheCleanup(): void
    {
        $accounts = new AccountRegistry($this->database);
        $this->addresses->insert('a@x.test', 1000, 5000, 'kurs');
        $accounts->reserve('a@x.test', 'a@x.test', 1000);
        self::assertTrue($accounts->confirm('a@x.test', 'ENC2:x', 1500));
        self::assertSame([], $accounts->due(2000, 50));
        self::assertSame(1, $this->addresses->retireActive(2000));
        self::assertTrue($this->addresses->find('a@x.test')?->wasReset());
        self::assertEquals([new Account('a@x.test', 'a@x.test', null)], $accounts->due(2000, 50));
        $accounts->release('a@x.test');
        self::assertSame(0, $this->addresses->countGoogle());
    }

    public function testDailyCounters(): void
    {
        $this->addresses->insert('a@x.test', 1000, 5000, 'kurs');
        $this->addresses->insert('b@x.test', 3000, 5000, 'kurs');
        $this->addresses->markFirstMail('b@x.test', 3500);
        $this->addresses->markFirstMail('b@x.test', 9999);
        self::assertSame(1, $this->addresses->countCreatedSince('kurs', 2000));
        self::assertSame(1, $this->addresses->countUsedSince('kurs', 3500));
        self::assertSame(0, $this->addresses->countUsedSince('kurs', 3501));
    }
}
