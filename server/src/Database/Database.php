<?php

declare(strict_types=1);

namespace Malzimail\Database;

use PDO;
use PDOException;
use PDOStatement;

/**
 * Thin PDO wrapper: prepared statements only, errors always throw. A lost connection is replaced
 * before the next statement; the statement during which it broke still fails.
 */
final class Database
{
    private const int DUPLICATE_KEY = 1062;
    private const int INCORRECT_VALUE = 1366;

    /** Killed, gone away, lost, closed because of inactivity. */
    private const array LOST = [1927, 2006, 2013, 4031];

    /** True while something is going on that a new connection would not know about. */
    private bool $isBound = false;

    /** @param \Closure(): PDO $connect */
    public function __construct(private PDO $pdo, private readonly \Closure $connect)
    {
    }

    public static function connect(
        string $host,
        string $name,
        string $user,
        #[\SensitiveParameter] string $password,
    ): self {
        [$server, $port] = array_pad(explode(':', $host, 2), 2, '3306');
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $server, (int) $port, $name);

        $connect = static fn (): PDO => new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 10,
        ]);

        return new self($connect(), $connect);
    }

    /**
     * @param list<int|string|null> $values
     * @return array<string, int|string|null>|null
     */
    public function row(string $sql, array $values = []): ?array
    {
        return $this->rows($sql, $values)[0] ?? null;
    }

    /**
     * @param list<int|string|null> $values
     * @return list<array<string, int|string|null>>
     */
    public function rows(string $sql, array $values = []): array
    {
        /** @var list<array<string, int|string|null>> $rows */
        $rows = $this->run($sql, $values)->fetchAll();

        return $rows;
    }

    /** @param list<int|string|null> $values */
    public function number(string $sql, array $values = []): int
    {
        return (int) $this->run($sql, $values)->fetchColumn();
    }

    /**
     * @param list<int|string|null> $values
     * @return int number of changed rows
     */
    public function execute(string $sql, array $values = []): int
    {
        return $this->run($sql, $values)->rowCount();
    }

    /**
     * Insert that reports an existing key instead of failing. INSERT IGNORE would
     * also hide unrelated errors such as truncated values.
     *
     * @param list<int|string|null> $values
     */
    public function insertUnique(string $sql, array $values): bool
    {
        return $this->insertedRows($sql, $values) === 1;
    }

    /**
     * @param list<int|string|null> $values
     * @return int|null null when the key already exists; 0 when an INSERT ... SELECT found nothing to insert
     */
    public function insertedRows(string $sql, array $values): ?int
    {
        try {
            return $this->execute($sql, $values);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === self::DUPLICATE_KEY) {
                return null;
            }
            throw $error;
        }
    }

    /**
     * All or nothing. Not for table definitions: they end a transaction without notice.
     *
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function transaction(callable $work): mixed
    {
        $this->onLiveConnection(fn (PDO $pdo): bool => $pdo->beginTransaction());
        try {
            $result = $this->onOneConnection($work);
            $this->pdo->commit();

            return $result;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    /**
     * For work that belongs to its connection, such as a transaction or a lock: ends when it breaks.
     *
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function onOneConnection(callable $work): mixed
    {
        $before = $this->isBound;
        $this->isBound = true;
        try {
            return $work();
        } finally {
            $this->isBound = $before;
        }
    }

    /** Was it the value (too long, not allowed) and not the database that caused the error? */
    public static function refusesValue(\Throwable $error): bool
    {
        if (!$error instanceof PDOException) {
            return false;
        }
        $state = $error->errorInfo[0] ?? '';

        return ($error->errorInfo[1] ?? null) === self::INCORRECT_VALUE
            || (is_string($state) && in_array(substr($state, 0, 2), ['22', '23'], true));
    }

    /**
     * Only for steps that change nothing yet, so that they can be repeated.
     *
     * @template T
     * @param callable(PDO): T $step
     * @return T
     */
    private function onLiveConnection(callable $step): mixed
    {
        try {
            return $step($this->pdo);
        } catch (PDOException $error) {
            if ($this->isBound || !in_array($error->errorInfo[1] ?? null, self::LOST, true)) {
                throw $error;
            }
            $this->pdo = ($this->connect)();

            return $step($this->pdo);
        }
    }

    /** @param list<int|string|null> $values */
    private function run(string $sql, array $values): PDOStatement
    {
        $statement = $this->onLiveConnection(fn (PDO $pdo): PDOStatement => $pdo->prepare($sql));
        foreach ($values as $index => $value) {
            $type = match (true) {
                $value === null => PDO::PARAM_NULL,
                is_int($value) => PDO::PARAM_INT,
                default => PDO::PARAM_STR,
            };
            $statement->bindValue($index + 1, $value, $type);
        }
        $statement->execute();

        return $statement;
    }
}
