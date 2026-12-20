<?php

declare(strict_types=1);

namespace Malzimail\Database;

/**
 * Applies the SQL files in migrations/ once each, in file name order. Table definitions cannot
 * be rolled back, so every statement has to be repeatable (IF NOT EXISTS).
 */
final readonly class Migrator
{
    /** The program needs at least this one; it tells an incomplete upload from a finished one. */
    public const string REQUIRED = '0002_reliability.sql';

    /** Last line of every file. Without it the upload was interrupted. */
    public const string LAST_LINE = '-- end of migration';

    /** The first file is older than this rule and never changes again. */
    private const string FIRST = '0001_init.sql';
    private const string FIRST_SHA256 = '0d682fc6584f4deca7ab02b52d533c85e655b1df816e44f4a02740346490f868';

    public function __construct(
        private Database $database,
        private string $directory,
        private int $lockSeconds = 10,
    ) {
    }

    /**
     * For a new, empty database.
     *
     * @return list<string> names of the newly applied files
     */
    public function migrate(): array
    {
        $this->database->execute(
            'CREATE TABLE IF NOT EXISTS schema_migrations (name VARCHAR(191) NOT NULL PRIMARY KEY) ENGINE=InnoDB',
        );

        return $this->update();
    }

    /**
     * For an existing instance, on every request: costs one tiny query when nothing is missing.
     * A database without any malziMAIL tables is an error here, not a reason to create them.
     *
     * @return list<string> names of the newly applied files
     */
    public function update(): array
    {
        if ($this->pending() === []) {
            return [];
        }

        return $this->database->onOneConnection($this->updateUnderLock(...));
    }

    /** @return list<string> */
    private function updateUnderLock(): array
    {
        // Named locks belong to the whole database server, which other customers may share.
        $lock = 'malzimail:' . md5((string) ($this->database->row('SELECT DATABASE() AS name')['name'] ?? ''));
        if ($this->database->number('SELECT GET_LOCK(?, ?)', [$lock, $this->lockSeconds]) !== 1) {
            throw new \RuntimeException('Another request is still updating the database.');
        }
        try {
            $pending = $this->pending();
            foreach ($pending as $name => $path) {
                $this->apply($path);
                $this->database->execute('INSERT INTO schema_migrations (name) VALUES (?)', [$name]);
            }
        } finally {
            $this->database->number('SELECT RELEASE_LOCK(?)', [$lock]);
        }

        return array_keys($pending);
    }

    /** @return array<string, string> file name => path */
    private function pending(): array
    {
        $done = array_column($this->database->rows('SELECT name FROM schema_migrations'), 'name');

        return array_diff_key($this->files(), array_flip(array_map(strval(...), $done)));
    }

    /** @return array<string, string> file name => path */
    private function files(): array
    {
        $paths = glob($this->directory . '/*.sql');
        if ($paths === false || $paths === []) {
            throw new \RuntimeException('No migration files found.');
        }
        sort($paths);
        $files = array_combine(array_map(basename(...), $paths), $paths);
        if (!isset($files[self::REQUIRED])) {
            throw new \RuntimeException('Migration file is missing, the upload is not complete: ' . self::REQUIRED);
        }

        return $files;
    }

    private function apply(string $path): void
    {
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new \RuntimeException('Migration file is not readable: ' . basename($path));
        }
        if (!self::isComplete(basename($path), str_replace("\r", '', $sql))) {
            throw new \RuntimeException('Migration file is not complete, please upload it again: ' . basename($path));
        }
        $withoutComments = (string) preg_replace('/^--.*$/m', '', $sql);
        foreach (explode(';', $withoutComments) as $statement) {
            if (trim($statement) !== '') {
                $this->database->execute($statement);
            }
        }
    }

    private static function isComplete(string $name, string $sql): bool
    {
        return $name === self::FIRST
            ? hash('sha256', $sql) === self::FIRST_SHA256
            : str_ends_with(rtrim($sql), "\n" . self::LAST_LINE);
    }
}
