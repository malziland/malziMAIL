<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Support\ErrorSummary;
use Malzimail\Tests\WebTestCase;

/** Database errors quote the values they are about. None of them may get into the log. */
final class LogPrivacyTest extends WebTestCase
{
    private const string SECRET = 'geheimer.name';

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
    }

    protected function tearDown(): void
    {
        $this->database->execute('DROP TRIGGER IF EXISTS malzimail_test_insert');
        $this->database->execute('DROP TRIGGER IF EXISTS malzimail_test_delete');
        parent::tearDown();
    }

    public function testACrashDoesNotQuoteTheValuesOfACall(): void
    {
        // PHP itself writes the report then, so only this setting can keep passwords out of it.
        $index = (string) file_get_contents(dirname(__DIR__, 2) . '/public/index.php');
        $start = explode("require \$root . '/vendor", $index);
        self::assertCount(2, $start);
        self::assertStringContainsString("ini_set('zend.exception_ignore_args', '1');", $start[0]);
    }

    public function testARequestLeavesNoValueBehind(): void
    {
        $link = self::access('', $this->startWorkshop());
        $this->refuse('insert', 'addresses');
        [$answer, $log] = self::logged(fn () => $this->call('/api/address', ['x' => '1'], $link));
        self::assertSame(500, $answer->status);
        self::assertStringContainsString('Request failed: PDOException in Database.php:', $log);
        self::assertMatchesRegularExpression('/SQLSTATE \w{5} error \d+$/m', $log);
        self::assertStringNotContainsString(self::SECRET, $log);
    }

    public function testTheBackgroundWorkLeavesNoValueBehind(): void
    {
        $link = self::access('', $this->startWorkshop());
        $address = self::data($this->call('/api/address', ['x' => '1'], $link))['address'];
        self::assertIsString($address);
        $this->clock->now += 600_001;
        $this->imap->mails = [1 => "To: $address\r\nSubject: x\r\n\r\nx"];
        $this->call('/cron');
        foreach (['insert', 'delete'] as $event) {
            $this->refuse($event, 'messages');
        }
        $this->imap->mails = [2 => "To: $address\r\nSubject: x\r\n\r\nx"];
        [, $log] = self::logged(function (): void {
            $this->clock->now += 10_000;
            $this->services()->mailSync()->run();
            $this->clock->now += 48 * 3_600_000;
            $this->call('/cron');
        });
        self::assertStringContainsString('Mail collection failed: PDOException', $log);
        self::assertStringContainsString('Cleanup step failed: PDOException', $log);
        self::assertStringNotContainsString(self::SECRET, $log);
    }

    private function refuse(string $event, string $table): void
    {
        $this->database->execute("CREATE TRIGGER malzimail_test_$event BEFORE $event ON $table FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '" . self::SECRET . "'");
    }

    public function testOnlyTextsOfThisProgramAreUsed(): void
    {
        $own = ErrorSummary::of(new \RuntimeException('Mail server is not reachable.'));
        self::assertStringEndsWith('LogPrivacyTest.php:' . __LINE__ - 1 . ' Mail server is not reachable.', $own);
        self::assertStringNotContainsString(self::SECRET, ErrorSummary::of(new \ValueError(self::SECRET)));
        $foreign = new \PDOException(self::SECRET);
        self::assertStringEndsWith('SQLSTATE - error 0', ErrorSummary::of($foreign));
    }
}
