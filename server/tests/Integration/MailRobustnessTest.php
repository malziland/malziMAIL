<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use PHPUnit\Framework\Attributes\TestWith;
use Malzimail\Mail\TlsImapConnection;
use Malzimail\Tests\WebTestCase;

/** No single mail and no full mailbox may keep the others from arriving. */
final class MailRobustnessTest extends WebTestCase
{
    private const string TRIGGER = 'malzimail_test_refuse';

    private string $token;

    private string $address;

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        $this->token = $this->startWorkshop();
        $address = self::data($this->call('/api/address', ['x' => '1'], self::access('', $this->token)))['address'];
        self::assertIsString($address);
        $this->address = $address;
        $this->clock->now += 10_000;
    }

    protected function tearDown(): void
    {
        $this->database->execute('DROP TRIGGER IF EXISTS ' . self::TRIGGER);
        parent::tearDown();
    }

    #[TestWith(['plain', 'text_body'])]
    #[TestWith(['html', 'html_body'])]
    public function testAHugeMailIsShortenedAndTheOthersArrive(string $type, string $field): void
    {
        $line = str_repeat('ä', 38) . "\r\n";
        $head = "To: {$this->address}\r\nSubject: Riesig\r\nContent-Type: text/$type; charset=utf-8\r\n\r\nx";
        $this->imap->mails = [
            1 => $this->mail(str_repeat('ü', 100_000), 'Text'),
            2 => $head . str_repeat($line, intdiv(20_971_520, strlen($line))),
            3 => $this->mail('Normal', 'Hallo'),
        ];
        self::assertSame(['Normal', 'Riesig', str_repeat('ü', 1000)], $this->subjects());
        self::assertSame([], $this->imap->mails);
        $body = (string) self::mailsOf($this->services()->messages, $this->address)[1][$field];
        self::assertGreaterThan(200_000, strlen($body));
        self::assertLessThanOrEqual(1_048_576, strlen($body));
        self::assertStringStartsWith('xää', $body);
        self::assertTrue(mb_check_encoding($body, 'UTF-8'));
        self::assertStringNotContainsString('?', $body);
        self::assertSame(0, $this->services()->mailAttempts->count());
    }

    public function testAMailThatCannotBeStoredDoesNotHoldUpTheOthers(): void
    {
        $this->refuse('boese@y.test');
        $this->imap->mails = [1 => $this->mail('Gift', 'x', 'boese@y.test'), 2 => $this->mail('Danach', 'x')];
        self::assertSame(['Danach'], $this->quietly($this->subjects(...)));
        self::assertSame([1], array_keys($this->imap->mails));
        self::assertSame(1, $this->services()->mailAttempts->count());
        $this->database->execute('DROP TRIGGER ' . self::TRIGGER);
        $this->clock->now += 60_000;
        self::assertSame(['Gift', 'Danach'], $this->subjects());
        self::assertSame(0, $this->services()->mailAttempts->count());
    }

    public function testAMailIsGivenUpOnlyWhenItsAddressHasEnded(): void
    {
        $this->refuse('boese@y.test');
        $this->imap->mails = [1 => $this->mail('Gift', 'x', 'boese@y.test')];
        $start = $this->clock->now;
        $this->quietly(function () use ($start): void {
            while ($this->imap->mails !== [] && $this->clock->now < $start + 4 * 86_400_000) {
                $this->services()->mailSync()->run();
                $this->clock->now += 600_000;
            }
        });
        self::assertSame([], $this->imap->mails);
        self::assertGreaterThan(48 * 3_600_000, $this->clock->now - $start);
        self::assertLessThan(50 * 3_600_000, $this->clock->now - $start);
        self::assertSame(0, $this->services()->mailAttempts->count());
    }

    public function testTheAttemptIsStoredBeforeTheMailIsLoaded(): void
    {
        $stuck = null;
        $this->imap->mails = [1 => $this->mail('Eins', 'x')];
        $this->imap->onFetch = function () use (&$stuck): void {
            $stuck ??= $this->services()->mailAttempts->count();
        };
        self::assertSame(['Eins'], $this->subjects());
        self::assertSame(1, $stuck);
    }

    public function testExpiredDataIsDeletedBeforeTheMailboxIsOpened(): void
    {
        $left = null;
        $this->clock->now += 48 * 3_600_000;
        $this->imap->mails = [1 => $this->mail('Eins', 'x')];
        $this->imap->onFetch = function () use (&$left): void {
            $left ??= $this->services()->addresses->countGoogle();
        };
        $this->quietly(fn () => $this->call('/cron'));
        self::assertSame(0, $left);
    }

    public function testAVeryFullMailboxIsReadCompletely(): void
    {
        $this->imap->mails = array_fill(1, 20_000, 'weg');
        $this->imap->mails[20_001] = $this->mail('Neu', 'x');
        $this->quietly(fn () => self::assertSame(['Neu'], $this->subjects()));
        self::assertCount(19_951, $this->imap->mails);
        self::assertFalse($this->services()->mailSync()->hasFailed());
    }

    public function testTheDailyCallEmptiesTheMailboxWithinItsTime(): void
    {
        $this->imap->mails = array_fill(1, 400, 'weg');
        $this->imap->onFetch = function (): void {
            $this->clock->now += 100;
        };
        $this->quietly(fn () => $this->call('/cron'));
        self::assertCount(150, $this->imap->mails);
        $this->clock->now += 10_000;
        // Shortly after a cleanup: the mailbox is emptied all the same.
        $this->quietly(fn () => $this->call('/cron'));
        self::assertSame([], $this->imap->mails);
    }

    public function testAnUnreadableListIsAFailureAndNotAnEmptyMailbox(): void
    {
        foreach (["* SEARCH 1 2 x\r\n", ''] as $answer) {
            $this->clock->now += 10_000;
            $this->imap->searchAnswer = $answer;
            $this->quietly($this->subjects(...));
            self::assertTrue($this->services()->mailSync()->hasFailed());
        }
    }

    public function testAConnectionReadsVeryLongLines(): void
    {
        $stream = fopen('php://memory', 'w+');
        self::assertNotFalse($stream);
        $line = '* SEARCH' . str_repeat(' 1234567', 20_000);
        fwrite($stream, "$line\r\n* OK\r\n");
        rewind($stream);
        $class = new \ReflectionClass(TlsImapConnection::class);
        $connection = $class->newInstanceWithoutConstructor();
        $class->getProperty('stream')->setValue($connection, $stream);
        self::assertSame([$line, '* OK'], [$connection->readLine(), $connection->readLine()]);
    }

    public function testAnUnknownNameInADeliveryHeaderIsPassedOver(): void
    {
        $this->imap->mails = [
            1 => "Delivered-To: postfach@x.test\r\n" . $this->mail('Sammel', 'x'),
            2 => "Envelope-To: alle@x.test\r\nDelivered-To: {$this->address}\r\nSubject: Zweite\r\n\r\nx",
        ];
        self::assertSame(['Zweite', 'Sammel'], $this->subjects());
    }

    public function testAnEndedAddressStillDecides(): void
    {
        $this->services()->addresses->insert('alt@x.test', 1, 2, $this->token);
        $this->imap->mails = [1 => "Envelope-To: alt@x.test\r\n" . $this->mail('Fremd', 'x')];
        self::assertSame([], $this->quietly($this->subjects(...)));
    }

    public function testDroppingIsLoggedWithoutAnyAddress(): void
    {
        $log = (string) tempnam(sys_get_temp_dir(), 'malzimail-log');
        $previous = (string) ini_set('error_log', $log);
        try {
            $this->imap->mails = [
                1 => "To: niemand@x.test\r\n\r\nx",
                2 => "To: a@else.test\r\n\r\nx",
                3 => "Subject: ohne\r\n\r\nx",
            ];
            $this->subjects();
            $text = (string) file_get_contents($log);
        } finally {
            ini_set('error_log', $previous);
            unlink($log);
        }
        self::assertSame(3, substr_count($text, 'Mail dropped'));
        self::assertStringNotContainsString('@', $text);
        self::assertStringNotContainsString('niemand', $text);
    }

    private function mail(string $subject, string $text, string $from = 's@y.test'): string
    {
        return "To: {$this->address}\r\nFrom: $from\r\nSubject: $subject\r\n\r\n$text";
    }

    /** The database refuses the mails of this sender: by default because of their content. */
    private function refuse(string $sender, string $state = '22001'): void
    {
        $this->database->execute(
            'CREATE TRIGGER ' . self::TRIGGER . " BEFORE INSERT ON messages FOR EACH ROW
             IF NEW.from_addr = '$sender' THEN SIGNAL SQLSTATE '$state'; END IF",
        );
    }

    /** @return list<mixed> what the participant sees, newest first */
    private function subjects(): array
    {
        $response = $this->call('/api/messages', [], self::access($this->address, $this->token));
        self::assertSame(200, $response->status);
        $mails = self::data($response)['messages'];
        self::assertIsArray($mails);

        return array_column($mails, 'subject');
    }
}
