<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Address\AddressRepository;
use Malzimail\Mail\ImapFailure;
use Malzimail\Mail\ImapMailbox;
use Malzimail\Mail\MailAttempts;
use Malzimail\Mail\MailCollector;
use Malzimail\Mail\MailDelivery;
use Malzimail\Mail\MessageParser;
use Malzimail\Mail\MessageRepository;
use Malzimail\Security\Cipher;
use Malzimail\Settings\SettingsRepository;
use Malzimail\Tests\DatabaseTestCase;
use Malzimail\Tests\FakeImap;
use Malzimail\Tests\FixedClock;
use Malzimail\Workshop\WorkshopRepository;

final class MailCollectorTest extends DatabaseTestCase
{
    private const string MIME = "Return-Path: <Sender@Example.com>\r\nEnvelope-To: a@x.test\r\n"
        . "To: someone@else.test\r\nSubject: =?UTF-8?Q?Gr=C3=BC=C3=9Fe?=\r\nMIME-Version: 1.0\r\n"
        . "Content-Type: multipart/alternative; boundary=b\r\n\r\n"
        . "--b\r\nContent-Type: text/plain; charset=iso-8859-1\r\n\r\nF\xfcr dich\r\n"
        . "--b\r\nContent-Type: text/html; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . "PGI+RsO8ciBkaWNoPC9iPg==\r\n--b--\r\n";

    private FixedClock $clock;

    private MessageRepository $messages;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clock = new FixedClock();
        $this->messages = new MessageRepository($this->database, new Cipher(str_repeat('k', 32), 'mail'));
        (new WorkshopRepository($this->database))->start('kurs', 'Kurs', $this->clock->now);
        $addresses = new AddressRepository($this->database);
        $addresses->insert('a@x.test', $this->clock->now, $this->clock->now + 1000, 'kurs');
        $addresses->insert('b@x.test', $this->clock->now, $this->clock->now + 1000, 'kurs');
    }

    public function testMailIsDecodedStoredEncryptedAndRemovedFromTheServer(): void
    {
        $server = new FakeImap([5 => self::MIME]);
        self::assertSame(1, $this->collect($server));
        self::assertSame([], $server->mails);
        $mail = self::mailsOf($this->messages, 'a@x.test')[0];
        self::assertSame('sender@example.com', $mail['from_addr']);
        self::assertSame('Grüße', $mail['subject']);
        self::assertSame('Für dich', trim((string) $mail['text_body']));
        self::assertSame('<b>Für dich</b>', $mail['html_body']);
        $stored = $this->database->row('SELECT subject, text_body, html_body FROM messages') ?? [];
        foreach ($stored as $value) {
            self::assertStringStartsWith('ENC2:', (string) $value);
        }
        self::assertSame(1, $this->database->number('SELECT COUNT(*) FROM addresses WHERE first_mail_at IS NOT NULL'));
    }

    public function testARetryDoesNotStoreTheMailTwice(): void
    {
        $this->collect(new FakeImap([5 => self::MIME]));
        $this->collect(new FakeImap([5 => self::MIME]));
        self::assertCount(1, $this->messages->headers('a@x.test', 10));
    }

    public function testToAndCcAreUsedWithoutADeliveryHeader(): void
    {
        $raw = "From: s@y.test\r\nTo: A <A@x.test>, c@other.test\r\nCc: b@x.test\r\nSubject: Hi\r\n\r\nText";
        $this->collect(new FakeImap([1 => $raw]));
        self::assertCount(1, $this->messages->headers('a@x.test', 10));
        self::assertCount(1, $this->messages->headers('b@x.test', 10));
    }

    public function testTheTopmostDeliveryHeaderWins(): void
    {
        $raw = "Envelope-To: a@x.test\r\nEnvelope-To: b@x.test\r\nTo: b@x.test\r\n\r\nText";
        $this->collect(new FakeImap([1 => $raw]));
        self::assertCount(0, $this->messages->headers('b@x.test', 10));
    }

    public function testAFullWorkshopSharesOneMailboxWithoutMixUps(): void
    {
        $addresses = new AddressRepository($this->database);
        $mails = [];
        for ($i = 0; $i < 50; $i++) {
            $addresses->insert("p$i@x.test", $this->clock->now, $this->clock->now + 1000, 'kurs');
            $mails[$i + 1] = "Envelope-To: p$i@x.test\r\nTo: list@else.test\r\nSubject: Code $i\r\n\r\nText $i";
            $mails[$i + 51] = "To: P$i@x.test\r\nSubject: Code $i\r\n\r\nText $i";
        }
        ksort($mails);
        for ($round = 0; $mails !== []; $round++) {
            self::assertLessThan(100, $round, 'The mails stay in the mailbox.');
            $server = new FakeImap($mails);
            self::assertGreaterThan(0, $this->collect($server));
            $mails = $server->mails;
        }
        for ($i = 0; $i < 50; $i++) {
            $subjects = array_column(self::mailsOf($this->messages, "p$i@x.test"), 'subject');
            self::assertSame(["Code $i", "Code $i"], $subjects);
        }
    }

    public function testUnknownExpiredAndStoppedAreDropped(): void
    {
        $unknown = "To: nobody@x.test, aa@x.test.evil\r\n\r\nText";
        $this->quietly(fn () => $this->collect(new FakeImap([1 => $unknown])));
        $this->clock->now += 1000;
        $this->quietly(fn () => $this->collect(new FakeImap([2 => self::MIME])));
        $this->clock->now -= 1000;
        (new WorkshopRepository($this->database))->stopAll();
        $server = new FakeImap([3 => self::MIME]);
        $this->quietly(fn () => $this->collect($server));
        self::assertSame([], $server->mails);
        self::assertSame(0, $this->messages->lastReceivedAt());
    }

    public function testBrokenMailsDoNotBlockTheMailbox(): void
    {
        $broken = "To: a@x.test\r\nContent-Type: multipart/mixed\r\nSubject: \xff\xfe\r\n\r\n--\xff";
        $server = new FakeImap([1 => $broken, 2 => self::MIME]);
        self::assertSame(2, $this->collect($server));
        self::assertSame([], $server->mails);
        self::assertCount(2, $this->messages->headers('a@x.test', 10));
        self::assertNotFalse(json_encode(self::mailsOf($this->messages, 'a@x.test')));
    }

    public function testWrongPasswordIsReported(): void
    {
        $this->expectException(ImapFailure::class);
        (new ImapMailbox(new FakeImap()))->open('*@x.test', 'wrong');
    }

    public function testRetention(): void
    {
        $this->collect(new FakeImap([1 => self::MIME]));
        self::assertSame(0, $this->messages->deleteRetired($this->clock->now, $this->clock->now));
        self::assertSame(1, $this->messages->deleteRetired($this->clock->now, $this->clock->now + 1000));
    }

    private function collect(FakeImap $server): int
    {
        $mailbox = new ImapMailbox($server);
        $mailbox->open('*@x.test', 'se"cret\\');
        $delivery = new MailDelivery(
            new AddressRepository($this->database),
            new WorkshopRepository($this->database),
            $this->messages,
            $this->clock,
        );

        $attempts = new MailAttempts(
            $this->database,
            new SettingsRepository($this->database, $this->clock),
            $this->clock,
        );
        $collector = new MailCollector($delivery, new MessageParser('x.test'), $attempts, $this->clock);

        return $collector->collect($mailbox, 15_000);
    }
}
