<?php

declare(strict_types=1);

namespace Malzimail\Tests;

use Malzimail\Database\Database;
use Malzimail\Database\Migrator;
use Malzimail\Mail\MessageRepository;
use PHPUnit\Framework\TestCase;

/** Runs against a real, local MariaDB that holds nothing but test data. */
abstract class DatabaseTestCase extends TestCase
{
    protected Database $database;

    protected function setUp(): void
    {
        $this->database = $this->connect();
        (new Migrator($this->database, dirname(__DIR__) . '/migrations'))->migrate();
        $tables = ['workshops', 'addresses', 'messages', 'settings', 'mail_attempts', 'google_account_states'];
        foreach ($tables as $table) {
            $this->database->execute('DELETE FROM ' . $table);
        }
    }

    protected function connect(): Database
    {
        $host = getenv('TEST_DB_HOST');
        $host = $host === false ? '127.0.0.1:33911' : $host;

        return Database::connect($host, 'malzimail_test', 'malzimail_test', 'local-test-only');
    }

    /** @return list<array<string, int|string|null>> all mails of an address with their content, oldest first */
    protected static function mailsOf(MessageRepository $messages, string $address): array
    {
        $mails = array_map(fn (int $id) => $messages->complete($id, $address), $messages->ids($address, 100));

        return array_values(array_filter($mails, fn (?array $mail): bool => $mail !== null));
    }

    /**
     * Runs code that is expected to write to the error log, and checks that it did.
     *
     * @template T
     * @param callable(): T $action
     * @return T
     */
    protected function quietly(callable $action): mixed
    {
        [$result, $log] = self::logged($action);
        self::assertNotSame('', $log);

        return $result;
    }

    /**
     * @template T
     * @param callable(): T $action
     * @return array{T, string} its result and what it wrote to the error log
     */
    protected static function logged(callable $action): array
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'malzimail-log');
        $previous = (string) ini_set('error_log', $file);
        try {
            $result = $action();

            return [$result, (string) file_get_contents($file)];
        } finally {
            ini_set('error_log', $previous);
            unlink($file);
        }
    }
}
