<?php

declare(strict_types=1);

namespace Malzimail\Tests\Unit;

use Malzimail\Address\NameGenerator;
use Malzimail\Security\Cipher;
use Malzimail\Security\PasswordHasher;
use Malzimail\Security\Unreadable;
use PHPUnit\Framework\TestCase;

final class SecurityTest extends TestCase
{
    private const string KEY = 'unit-test-key-unit-test-key-1234';

    public function testCipherRoundTripAndRandomIv(): void
    {
        $cipher = new Cipher(self::KEY, 'mail');
        $first = $cipher->encrypt('Grüße aus dem Kurs');
        self::assertStringStartsWith('ENC2:', $first);
        self::assertNotSame($first, $cipher->encrypt('Grüße aus dem Kurs'));
        self::assertSame('Grüße aus dem Kurs', $cipher->decrypt($first));
        self::assertSame('', $cipher->encrypt(''));
    }

    public function testCipherSeparatesContextsAndDetectsTampering(): void
    {
        $cipher = new Cipher(self::KEY, 'mail');
        $stored = $cipher->encrypt('geheim');
        self::assertSame(Cipher::UNREADABLE, (new Cipher(self::KEY, 'google'))->decrypt($stored));
        $raw = (string) base64_decode(substr($stored, 5), true);
        $raw[13] = chr(ord($raw[13]) ^ 1);
        self::assertSame(Cipher::UNREADABLE, $cipher->decrypt('ENC2:' . base64_encode($raw)));
        self::assertSame(Cipher::UNREADABLE, $cipher->decrypt('plain text'));
    }

    public function testNoTextIsMistakenForAnUnreadableValue(): void
    {
        $cipher = new Cipher(self::KEY, 'mail');
        $stored = $cipher->encrypt(Cipher::UNREADABLE);
        self::assertTrue($cipher->canRead($stored));
        self::assertSame(Cipher::UNREADABLE, $cipher->reveal($stored));
        self::assertFalse((new Cipher(self::KEY, 'google'))->canRead($stored));
        $this->expectException(Unreadable::class);
        (new Cipher(self::KEY, 'google'))->reveal($stored);
    }

    public function testCipherRefusesAMissingKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Cipher('', 'mail');
    }

    public function testPasswords(): void
    {
        $hasher = new PasswordHasher();
        $hash = $hasher->hash('correct horse');
        self::assertStringStartsWith('$argon2id$v=19$m=19456,t=2,p=1$', $hash);
        self::assertTrue($hasher->verify('correct horse', $hash));
        self::assertFalse($hasher->verify('wrong', $hash));
        self::assertFalse($hasher->verify('', $hash));
    }

    public function testGeneratedNames(): void
    {
        $names = new NameGenerator();
        for ($i = 0; $i < 200; $i++) {
            self::assertMatchesRegularExpression('/^[a-z]{4,}[1-9]\d{3}$/', $names->friendlyLogin());
            self::assertMatchesRegularExpression('/^[a-z]{3,}[1-9]\d{3}-[a-km-np-z2-9]{3}$/', $names->linkToken());
            self::assertMatchesRegularExpression('/^ws-[a-km-np-z2-9]{8}$/', $names->plainMailbox());
        }
        self::assertSame([], array_intersect(NameGenerator::LOGIN_WORDS, NameGenerator::LINK_WORDS));
    }
}
