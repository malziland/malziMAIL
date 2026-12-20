<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Database\Database;
use Malzimail\Tests\DatabaseTestCase;

/** A lost connection is opened again, but never at the price of half or double work. */
final class DatabaseTest extends DatabaseTestCase
{
    private const string INSERT = 'INSERT INTO settings (name, value, updated_at) VALUES (?, 1, 1)';

    public function testALostConnectionIsOpenedAgain(): void
    {
        $this->loseConnection();
        $this->database->execute(self::INSERT, ['a']);
        $this->loseConnection();
        $this->database->transaction(fn () => $this->database->execute(self::INSERT, ['b']));
        $this->loseConnection();
        self::assertSame(2, $this->rows());
    }

    public function testATransactionIsNeverContinuedOnANewConnection(): void
    {
        try {
            $this->database->transaction(function (): void {
                $this->database->execute(self::INSERT, ['a']);
                $this->loseConnection();
                $this->database->execute(self::INSERT, ['b']);
            });
            self::fail('The second half was stored without the first.');
        } catch (\PDOException) {
            self::assertSame(0, $this->rows());
        }
    }

    public function testAStatementDuringWhichTheConnectionBreaksIsNotRepeated(): void
    {
        $own = $this->database->number('SELECT CONNECTION_ID()');
        try {
            $this->database->execute("KILL $own");
            self::fail('The connection did not break.');
        } catch (\PDOException $error) {
            // A second try would report that there is no such connection.
            self::assertContains($error->errorInfo[1] ?? null, [1927, 2006, 2013]);
        }
    }

    public function testWorkUnderALockEndsWithItsConnection(): void
    {
        $this->expectException(\PDOException::class);
        $this->database->onOneConnection(function (): void {
            $this->database->transaction(fn () => $this->database->execute(self::INSERT, ['a']));
            $this->loseConnection();
            $this->rows();
        });
    }

    public function testAWrongValueIsToldFromAFailureOfTheDatabase(): void
    {
        foreach ([['HY000', 1366], ['22001', 1406], ['23000', 1048]] as $info) {
            self::assertTrue(Database::refusesValue($this->error($info)));
        }
        self::assertFalse(Database::refusesValue($this->error(['HY000', 2006])));
        self::assertFalse(Database::refusesValue(new \RuntimeException('x')));
    }

    /** @param array{string, int} $info */
    private function error(array $info): \PDOException
    {
        $error = new \PDOException('x');
        $error->errorInfo = [...$info, 'x'];

        return $error;
    }

    private function rows(): int
    {
        return $this->database->number('SELECT COUNT(*) FROM settings');
    }

    private function loseConnection(): void
    {
        $own = $this->database->number('SELECT CONNECTION_ID()');
        $this->connect()->execute("KILL $own");
    }
}
