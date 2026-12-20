<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Database\Database;
use Malzimail\Mail\ImapFailure;
use Malzimail\Tests\WebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** A mail may only be lost because of its own content, and never without a notice. */
final class MailLossTest extends WebTestCase
{
    private const string TRIGGER = 'malzimail_test_loss';
    private const array INTERNAL = ['bad', 'Interner Fehler, bitte Fehlerprotokoll prüfen'];
    private const int MINUTE = 60_000;
    private const int LIFE = 48 * 60 * self::MINUTE;

    private string $address;

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        $link = self::access('', $this->startWorkshop());
        $address = self::data($this->call('/api/address', ['x' => '1'], $link))['address'];
        self::assertIsString($address);
        $this->address = $address;
        $this->imap->mails = [1 => $this->mail('Eins', 'eins@y.test'), 2 => $this->mail('Zwei', 'zwei@y.test')];
    }

    protected function tearDown(): void
    {
        $this->database->execute('DROP TRIGGER IF EXISTS ' . self::TRIGGER);
        parent::tearDown();
    }

    #[DataProvider('databaseErrors')]
    public function testABrokenDatabaseNeverCostsAMail(string $state): void
    {
        $this->onInsert("SIGNAL SQLSTATE '$state'");
        for ($i = 0; $i < 300; $i++) {
            $this->quietly($this->collect(...));
            self::assertSame(self::INTERNAL, $this->checkLine('mail'), "after $i minutes");
        }
        self::assertSame([1, 2], array_keys($this->imap->mails));
        $this->database->execute('DROP TRIGGER ' . self::TRIGGER);
        $this->collect();
        $this->collect();
        self::assertSame(['Eins', 'Zwei'], $this->subjects());
        self::assertSame(['ok', '✓ ok'], $this->checkLine('mail'));
    }

    public function testAMailThatCannotBeReadIsTriedAgain(): void
    {
        $this->imap->onFetch = function (int $uid): void {
            if ($uid === 1) {
                throw new \LogicException('x');
            }
        };
        for ($i = 0; $i < 10; $i++) {
            $this->clock->now += 60 * self::MINUTE; // the longest pause between two attempts
            $this->quietly($this->collect(...));
            self::assertSame([[1], ['Zwei']], [array_keys($this->imap->mails), $this->subjects()], "attempt $i");
        }
        $this->imap->onFetch = null;
        $this->clock->now += 60 * self::MINUTE;
        for ($i = 0; $i < 3; $i++) {
            $this->collect();
        }
        self::assertSame([[], ['Eins', 'Zwei']], [$this->imap->mails, $this->subjects()]);
    }

    /** @return iterable<string, array{string}> */
    public static function databaseErrors(): iterable
    {
        yield 'like a full disk' => ['45000'];
        yield 'every value is refused, so it is not about the mail' => ['22001'];
    }

    public function testAnUnknownErrorOfOneMailCostsNothingAndHoldsUpNobody(): void
    {
        $this->onInsert("IF NEW.from_addr = 'eins@y.test' THEN SIGNAL SQLSTATE '45000'; END IF");
        for ($i = 0; $i < 300; $i++) {
            self::logged($this->collect(...));
            self::assertSame(self::INTERNAL, $this->checkLine('mail'), "after $i minutes");
        }
        self::assertSame(['Zwei'], $this->subjects());
        self::assertSame([1], array_keys($this->imap->mails));
    }

    public function testABrokenConnectionNeverCostsAMail(): void
    {
        $this->imap->onFetch = function (int $uid): void {
            if ($uid === 1) {
                throw new ImapFailure('Connection lost.');
            }
        };
        for ($i = 0; $i < 300; $i++) {
            self::logged($this->collect(...));
            self::assertSame(['bad', 'Nicht erreichbar, bitte Postfach prüfen'], $this->checkLine('mail'));
            $this->clock->now += 10_000;
            $this->services()->mailSync()->run(); // the mail is not due again, but it still waits
            self::assertSame(['bad', 'Nicht erreichbar, bitte Postfach prüfen'], $this->checkLine('mail'));
        }
        self::assertSame(['Zwei'], $this->subjects());
        self::assertSame([1], array_keys($this->imap->mails));
    }

    public function testTheAttemptNoLongerCountsWhenTheMailIsStored(): void
    {
        // A connection that breaks while storing leaves no chance to correct the number afterwards.
        $this->onInsert('SET @seen = (SELECT SUM(attempts) FROM mail_attempts)');
        $this->collect();
        self::assertSame(0, (int) ($this->database->row('SELECT @seen AS seen')['seen'] ?? -1));
    }

    public function testAConnectionThatBreaksWhileLoadingCostsNothing(): void
    {
        $other = Database::connect(...array_values($this->databaseForm()));
        $this->imap->onFetch = function () use ($other): void {
            $other->execute('KILL ' . $this->database->number('SELECT CONNECTION_ID()'));
        };
        $this->collect();
        self::assertSame(['Eins', 'Zwei'], $this->subjects());
        self::assertSame([], $this->imap->mails);
        self::assertSame(0, $this->services()->mailAttempts->count());
    }

    public function testAProgramThatIsEndedAgainAndAgainCostsNothing(): void
    {
        for ($i = 0; $i < 40; $i++) {
            self::assertTrue($this->services()->mailAttempts->begin('77:1'));
        }
        $this->clock->now += self::LIFE - 2 * self::MINUTE;
        $this->collect();
        self::assertSame(['Eins', 'Zwei'], $this->subjects());
    }

    public function testAMailThatEndsTheProgramEveryTimeIsGivenUpInTheEnd(): void
    {
        $loaded = [];
        $this->imap->onFetch = function (int $uid) use (&$loaded): void {
            $loaded[] = $uid;
        };
        self::assertTrue($this->services()->mailAttempts->begin('77:1'));
        $this->clock->now += self::LIFE;
        $this->quietly($this->collect(...));
        self::assertSame([[2], []], [$loaded, $this->imap->mails]);
        self::assertSame('1 Mail verworfen, bitte Fehlerprotokoll prüfen', $this->checkLine('mail')[1]);
    }

    public function testAFailingMailIsTriedForAsLongAsItsAddressLives(): void
    {
        $this->services()->settings->set('address_ttl_hours', '2');
        $attempts = $this->services()->mailAttempts;
        self::assertTrue($attempts->begin('77:1'));
        self::assertSame(0, $attempts->countStuck()); // it is being worked on
        $this->clock->now += 2 * 3_600_000 - 1;
        self::assertTrue($attempts->begin('77:1'));
        $this->clock->now++;
        self::assertFalse($attempts->begin('77:1'));
        $attempts->hold('77:1');
        self::assertSame(['77:1' => $this->clock->now - 1 + 2 * self::MINUTE], $attempts->waiting());
        self::assertTrue($attempts->begin('77:1')); // nothing was wrong with it
        self::assertTrue($attempts->begin('77:9'));
        self::assertTrue($attempts->begin('77:9'));
        $this->services()->workshop()->stop();
        self::assertFalse($attempts->begin('77:9')); // nobody is left who could read it
    }

    public function testAMailThatHadToWaitTooLongIsReported(): void
    {
        $this->imap->mails[3] = "To: niemand@x.test\r\nSubject: Werbung\r\n\r\nText";
        foreach (['77:1', '77:3'] as $id) {
            $this->services()->mailAttempts->begin($id);
            $this->services()->mailAttempts->hold($id);
        }
        $this->clock->now += self::LIFE;
        $this->quietly($this->collect(...));
        self::assertSame([], $this->imap->mails);
        self::assertSame('1 Mail verworfen, bitte Fehlerprotokoll prüfen', $this->checkLine('mail')[1]);
    }

    public function testADeadDatabaseIsNotAskedForEveryMail(): void
    {
        $loaded = 0;
        $this->imap->onFetch = function () use (&$loaded): void {
            $loaded++;
        };
        $this->onInsert("SIGNAL SQLSTATE '45000'");
        $this->quietly($this->collect(...));
        self::assertSame(1, $loaded);
    }

    public function testStuckAndDroppedMailsAreShown(): void
    {
        $this->onInsert("IF NEW.from_addr = 'eins@y.test' THEN SIGNAL SQLSTATE '22001'; END IF");
        $this->quietly($this->collect(...));
        $this->quietly($this->collect(...));
        self::assertSame(['warn', '1 Mail hängt, neuer Versuch läuft von selbst'], $this->checkLine('mail'));
        self::assertSame(['Zwei'], $this->subjects());
        $this->clock->now += self::LIFE - 4 * self::MINUTE;
        self::logged($this->collect(...));
        self::assertSame([1], array_keys($this->imap->mails)); // its address still has a minute
        $this->clock->now += 60 * self::MINUTE;
        self::logged($this->collect(...));
        self::assertSame([], $this->imap->mails);
        self::assertSame(['warn', '1 Mail verworfen, bitte Fehlerprotokoll prüfen'], $this->checkLine('mail'));
        $this->imap->mails = [3 => str_repeat('x', 26_214_401)];
        $this->quietly($this->collect(...));
        self::assertSame(['warn', '2 Mails verworfen, bitte Fehlerprotokoll prüfen'], $this->checkLine('mail'));
        $this->clock->now += self::LIFE;
        self::assertSame(['ok', '✓ ok'], $this->checkLine('mail'));
    }

    public function testATooLargeMailIsNotLoadedButShown(): void
    {
        $loaded = [];
        $this->imap->onFetch = function (int $uid) use (&$loaded): void {
            $loaded[] = $uid;
        };
        $this->imap->mails[1] .= str_repeat('x', 26_214_401);
        $this->quietly($this->collect(...));
        self::assertSame([[2], []], [$loaded, $this->imap->mails]);
        self::assertSame('1 Mail verworfen, bitte Fehlerprotokoll prüfen', $this->checkLine('mail')[1]);
    }

    public function testARemovedMailIsNoLongerStuck(): void
    {
        $this->onInsert("IF NEW.from_addr = 'eins@y.test' THEN SIGNAL SQLSTATE '22001'; END IF");
        $this->quietly($this->collect(...));
        $this->imap->mails = [];
        $this->collect();
        self::assertSame(0, $this->services()->mailAttempts->count());
    }

    public function testACollectionThatDiesEveryTimeIsShown(): void
    {
        $begun = '';
        $this->imap->onFetch = function () use (&$begun): void {
            $begun = $this->services()->settings->get('unfinished:mail');
        };
        $this->collect();
        self::assertSame(['ok', '✓ ok'], $this->checkLine('mail'));
        // As if the web host had ended the program in the middle.
        $this->services()->settings->set('unfinished:mail', $begun);
        $this->clock->now += 5 * self::MINUTE;
        $this->services()->unfinishedRuns()->begin('mail'); // the next one begins, and will die as well
        $this->clock->now++;
        self::assertSame(['bad', 'Abgebrochen, bitte Fehlerprotokoll prüfen'], $this->checkLine('mail'));
        $this->collect();
        self::assertSame(['ok', '✓ ok'], $this->checkLine('mail'));
    }

    public function testACollectionThatNeverHappensIsShown(): void
    {
        $this->collect();
        $this->clock->now += 3 * 24 * 60 * self::MINUTE;
        $this->services()->settings->set('cron_last_at', (string) $this->clock->now);
        self::assertSame(['warn', 'Seit 3 Tagen kein Abruf, bitte Postfach prüfen'], $this->checkLine('mail'));
    }

    private function mail(string $subject, string $from): string
    {
        return "To: {$this->address}\r\nFrom: $from\r\nSubject: $subject\r\n\r\nText";
    }

    private function onInsert(string $action): void
    {
        $trigger = 'CREATE TRIGGER ' . self::TRIGGER . ' BEFORE INSERT ON messages FOR EACH ROW ';
        $this->database->execute($trigger . $action);
    }

    private function collect(): void
    {
        $this->clock->now += self::MINUTE;
        $this->services()->mailSync()->run();
    }

    /** @return list<mixed> in alphabetical order */
    private function subjects(): array
    {
        $subjects = array_column($this->services()->messages->headers($this->address, 10), 'subject');
        sort($subjects);

        return $subjects;
    }
}
