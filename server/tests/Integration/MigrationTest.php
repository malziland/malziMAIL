<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\App\Kernel;
use Malzimail\Database\Database;
use Malzimail\Database\Migrator;
use Malzimail\Http\Request;
use Malzimail\Http\Response;
use Malzimail\Tests\WebTestCase;

/** After an update of the files the database follows by itself. */
final class MigrationTest extends WebTestCase
{
    private const string EXTRA = '9999_test.sql';

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        $this->root = sys_get_temp_dir() . '/malzimail-root-' . bin2hex(random_bytes(6));
        mkdir($this->root . '/migrations', recursive: true);
        symlink(dirname(__DIR__, 2) . '/templates', $this->root . '/templates');
        foreach ((array) glob(dirname(__DIR__, 2) . '/migrations/*.sql') as $file) {
            copy((string) $file, $this->root . '/migrations/' . basename((string) $file));
        }
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), array_map(strval(...), (array) glob($this->root . '/migrations/*')));
        rmdir($this->root . '/migrations');
        unlink($this->root . '/templates');
        rmdir($this->root);
        $this->database->execute('DROP TABLE IF EXISTS migration_probe');
        $this->database->execute("DELETE FROM schema_migrations WHERE name LIKE '9999%'");
        (new Migrator($this->database, dirname(__DIR__, 2) . '/migrations'))->migrate();
        parent::tearDown();
    }

    public function testTheProgramAsksForTheNewestMigration(): void
    {
        self::assertFileExists($this->root . '/migrations/' . Migrator::REQUIRED);
        $files = array_map(basename(...), array_map(strval(...), (array) glob($this->root . '/migrations/*.sql')));
        sort($files);
        self::assertSame(Migrator::REQUIRED, array_last($files));
    }

    public function testAnOlderDatabaseIsUpdatedOnTheFirstRequest(): void
    {
        $this->database->execute('DROP TABLE mail_attempts');
        $this->database->execute('DROP TABLE google_account_states');
        $this->database->execute("DELETE FROM schema_migrations WHERE name <> '0001_init.sql'");
        self::assertSame(200, $this->visit()->status);
        self::assertSame(0, $this->database->number('SELECT COUNT(*) FROM mail_attempts'));
        self::assertSame(0, $this->database->number('SELECT COUNT(*) FROM google_account_states'));
    }

    public function testANewFileIsAppliedExactlyOnce(): void
    {
        $this->extra('CREATE TABLE IF NOT EXISTS migration_probe (id INT); INSERT INTO migration_probe VALUES (1)');
        self::assertSame([200, 200], [$this->visit()->status, $this->visit()->status]);
        self::assertSame(1, $this->database->number('SELECT COUNT(*) FROM migration_probe'));
    }

    public function testAFailureStopsEverythingUntilItIsSolved(): void
    {
        $this->extra('CREATE TABLE IF NOT EXISTS migration_probe (id INT); UPDATE no_such_table SET a = 1');
        for ($i = 0; $i < 2; $i++) {
            $page = $this->quietly($this->visit(...));
            self::assertSame(500, $page->status);
            self::assertStringContainsString('Störung', $page->body);
        }
        $this->extra('CREATE TABLE IF NOT EXISTS migration_probe (id INT)');
        self::assertSame(200, $this->visit()->status);
    }

    public function testAnIncompleteUploadIsNotUsed(): void
    {
        unlink($this->root . '/migrations/' . Migrator::REQUIRED);
        self::assertSame(500, $this->quietly($this->visit(...))->status);
    }

    public function testAHalfUploadedFileIsRefusedAndHealsByItself(): void
    {
        $file = $this->root . '/migrations/' . self::EXTRA;
        $whole = "CREATE TABLE IF NOT EXISTS migration_probe (id INT);\r\n" . Migrator::LAST_LINE . "\r\n";
        foreach (['', substr($whole, 0, 54), substr($whole, 0, -6), $whole . 'DO 1'] as $part) {
            file_put_contents($file, $part);
            self::assertSame(500, $this->quietly($this->visit(...))->status, $part);
            self::assertFalse($this->isRecorded(self::EXTRA));
        }
        file_put_contents($file, $whole);
        self::assertSame(200, $this->visit()->status);
        self::assertTrue($this->isRecorded(self::EXTRA));
    }

    public function testTheFirstFileIsCheckedAsWell(): void
    {
        $file = $this->root . '/migrations/0001_init.sql';
        $whole = (string) file_get_contents($file);
        $this->database->execute("DELETE FROM schema_migrations WHERE name = '0001_init.sql'");
        file_put_contents($file, substr($whole, 0, (int) strpos($whole, 'CREATE TABLE IF NOT EXISTS settings')));
        self::assertSame(500, $this->quietly($this->visit(...))->status);
        self::assertFalse($this->isRecorded('0001_init.sql'));
        // Some upload programs change the line ends. That does no harm.
        file_put_contents($file, str_replace("\n", "\r\n", $whole));
        self::assertSame(200, $this->visit()->status);
    }

    public function testOnlyOneRequestUpdatesTheDatabase(): void
    {
        $this->extra('CREATE TABLE IF NOT EXISTS migration_probe (id INT)');
        $other = Database::connect(...array_values($this->databaseForm()));
        $other->row('SELECT GET_LOCK(?, 0)', ['malzimail:' . md5('malzimail_test')]);
        try {
            (new Migrator($this->database, $this->root . '/migrations', 0))->update();
            self::fail('Two requests worked at the same time.');
        } catch (\RuntimeException $error) {
            self::assertStringContainsString('still updating', $error->getMessage());
        }
        self::assertFalse($this->isRecorded(self::EXTRA));
    }

    public function testALostConnectionIsNotReplacedDuringTheUpdate(): void
    {
        // The second file arrives only after the server has closed the idle connection, and with it the lock.
        $this->extra('SET SESSION wait_timeout = 1');
        $late = $this->root . '/migrations/9999_test_late.sql';
        exec('mkfifo ' . escapeshellarg($late));
        $script = 'sleep 2; printf "DO 1;\\n%s" "$1" > "$0"';
        $writer = proc_open(['sh', '-c', $script, $late, Migrator::LAST_LINE], [], $pipes);
        self::assertIsResource($writer);
        try {
            (new Migrator($this->database, $this->root . '/migrations'))->update();
            self::fail('The update went on without its lock.');
        } catch (\PDOException) {
            self::assertFalse($this->isRecorded('9999_test_late.sql'));
        } finally {
            proc_terminate($writer); // it still waits when nobody has read the file
            proc_close($writer);
        }
    }

    private function isRecorded(string $name): bool
    {
        return $this->database->number('SELECT COUNT(*) FROM schema_migrations WHERE name = ?', [$name]) === 1;
    }

    public function testAForeignEmptyDatabaseIsNotFilled(): void
    {
        $this->database->execute('RENAME TABLE schema_migrations TO schema_away');
        try {
            self::assertSame(500, $this->quietly($this->visit(...))->status);
            $count = "SELECT COUNT(*) FROM information_schema.tables
                      WHERE table_schema = DATABASE() AND table_name = 'schema_migrations'";
            self::assertSame(0, $this->database->number($count));
        } finally {
            $this->database->execute('RENAME TABLE schema_away TO schema_migrations');
        }
    }

    private function extra(string $sql): void
    {
        file_put_contents($this->root . '/migrations/' . self::EXTRA, $sql . "\n" . Migrator::LAST_LINE);
    }

    private function visit(): Response
    {
        $server = ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/', 'HTTP_HOST' => 'x.test', 'HTTPS' => 'on'];

        return (new Kernel($this->root, $this->storage, $this->outside()))->handle(new Request([], [], [], $server));
    }
}
