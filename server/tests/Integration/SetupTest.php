<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\App\Config;
use Malzimail\App\Outside;
use Malzimail\Configuration\InvalidInput;
use Malzimail\Http\HttpResult;
use Malzimail\Setup\SetupStore;
use Malzimail\Tests\FakeHttp;
use Malzimail\Tests\WebTestCase;

final class SetupTest extends WebTestCase
{
    public function testEveryPageLeadsToTheSetupFirst(): void
    {
        self::assertSame('/setup', $this->call('/')->headers['location']);
        self::assertSame('/setup', $this->call('/admin')->headers['location']);
        self::assertSame(503, $this->call('/api/messages')->status);
        self::assertStringContainsString('Schritt 1 von 4', $this->call('/setup')->body);
    }

    public function testFullSetupAndSelfLock(): void
    {
        $this->install();
        self::assertSame('/admin', $this->call('/setup')->headers['location']);
        self::assertSame('/admin', $this->call('/setup', $this->databaseForm())->headers['location']);
        self::assertStringContainsString('Workshop starten', $this->call('/admin')->body);
        $secrets = $this->database->rows(
            "SELECT value FROM settings WHERE name IN ('mail_password_enc', 'google_sa_key_enc')",
        );
        self::assertCount(2, $secrets);
        foreach ($secrets as $row) {
            self::assertStringStartsWith('ENC2:', (string) $row['value']);
        }
    }

    public function testMistakesAreExplainedAndNothingIsSkipped(): void
    {
        $wrong = [...$this->databaseForm(), 'password' => 'falsch'];
        $page = $this->call('/setup', $wrong);
        self::assertSame(400, $page->status);
        self::assertStringContainsString('Benutzername oder Passwort der Datenbank', $page->body);
        self::assertStringNotContainsString('falsch', $page->body);
        $this->call('/setup', $this->databaseForm());
        $mailbox = [...self::mailbox(), 'password' => 'no'];
        self::assertStringContainsString('Anmeldung abgelehnt', $this->call('/setup', $mailbox)->body);
        $skip = $this->call('/setup', ['step' => '4', 'subject' => 'a', 'google_domain' => 'b', 'sa_key' => '{}']);
        self::assertStringContainsString('Schritt 2 von 4', $skip->body);
        $this->call('/setup', [...$mailbox, 'password' => 'se"cret\\']);
        $short = $this->call('/setup', ['step' => '3', 'password' => 'neunzeich', 'password2' => 'neunzeich']);
        self::assertStringContainsString('zu kurz', $short->body);
        self::assertSame(303, $this->call(
            '/setup',
            ['step' => '3', 'password' => 'zehnzeiche', 'password2' => 'zehnzeiche'],
        )->status);
    }

    public function testGoogleHasToWorkBeforeTheSetupEnds(): void
    {
        $this->http = new FakeHttp(['GET' => [new HttpResult(403, '{}'), new HttpResult(200, '{}')]]);
        $this->call('/setup', $this->databaseForm());
        $this->call('/setup', self::mailbox());
        $this->call('/setup', ['step' => '3', 'password' => self::PASSWORD, 'password2' => self::PASSWORD]);
        $google = ['step' => '4', 'subject' => 'admin@x.test', 'google_domain' => 'x.test'];
        self::assertSame(400, $this->call('/setup', [...$google, 'sa_key' => 'kein json'])->status);
        $refused = $this->call('/setup', [...$google, 'sa_key' => self::serviceAccountKey()]);
        self::assertStringContainsString('Admin SDK API', $refused->body);
        self::assertSame('/setup', $this->call('/admin')->headers['location']);
        self::assertStringContainsString('startklar', $this->call('/setup', $google)->body);
    }

    public function testAStrangerCannotContinueTheSetup(): void
    {
        $this->call('/setup', $this->databaseForm());
        $this->cookies = [];
        self::assertSame(403, $this->call('/setup')->status);
        $takeover = ['step' => '3', 'password' => self::PASSWORD, 'password2' => self::PASSWORD];
        self::assertSame(403, $this->call('/setup', $takeover)->status);
        self::assertSame('', $this->services()->settings->get('admin_password_hash'));
    }

    public function testTheSetupWindowCloses(): void
    {
        $uploaded = (int) filectime(dirname(__DIR__, 2) . '/public/index.php');
        $this->clock->now = ($uploaded + 3600) * 1000;
        self::assertSame(200, $this->call('/setup')->status);
        $this->clock->now += 1000;
        self::assertSame(403, $this->call('/setup')->status);
        self::assertSame(403, $this->call('/setup', $this->databaseForm())->status);
    }

    public function testAFinishedDatabaseIsNotTakenOver(): void
    {
        $this->database->execute("INSERT INTO settings (name, value, updated_at) VALUES ('setup_completed', '1', 0)");
        $page = $this->call('/setup', $this->databaseForm());
        self::assertStringContainsString('schon ein fertig eingerichtetes malziMAIL', $page->body);
    }

    public function testLeftoversOfAnAbortedSetupAreRemoved(): void
    {
        $insert = 'INSERT INTO settings (name, value, updated_at) VALUES (?, ?, 0)';
        $this->database->execute($insert, ['mail_domain', 'alt.test']);
        $this->call('/setup', $this->databaseForm());
        self::assertSame('', $this->services()->settings->get('mail_domain'));
    }

    public function testTheSetupNamesEveryExtensionThatTheProgramNeeds(): void
    {
        $needed = [];
        foreach (['composer.json', 'composer.lock'] as $file) {
            $json = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/' . $file), true);
            self::assertIsArray($json);
            foreach ((array) ($json['packages'] ?? [$json]) as $package) {
                self::assertIsArray($package);
                $needed = [...$needed, ...array_keys((array) ($package['require'] ?? []))];
            }
        }
        $needed = array_unique(preg_filter('/^ext-/', '', array_map(strval(...), $needed)));
        sort($needed);
        // PHP cannot be built without json.
        $asked = new \ReflectionClassConstant(SetupStore::class, 'EXTENSIONS')->getValue();
        self::assertSame($asked, array_values(array_diff($needed, ['json'])));
    }

    public function testEveryInstanceGetsItsOwnKey(): void
    {
        $keys = [];
        for ($i = 0; $i < 2; $i++) {
            $this->cookies = [];
            $this->database->execute('DELETE FROM settings');
            $this->install();
            $keys[] = (string) Config::load($this->storage . '/config.php')?->key;
            unlink($this->storage . '/config.php');
        }
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/D', $keys[0]);
        self::assertNotSame($keys[0], $keys[1]);
    }

    public function testPasswordsAreNeverSentOverPlainHttp(): void
    {
        $plain = ['HTTPS' => 'off', 'SERVER_PORT' => '80'];
        self::assertSame('https://x.test/setup', $this->call('/setup', [], $plain)->headers['location']);
        self::assertSame(403, $this->call('/setup', $this->databaseForm(), $plain)->status);
    }

    public function testOnlyTheFirstOfTwoSimultaneousSetupsWins(): void
    {
        $store = new SetupStore(dirname(__DIR__, 2), $this->storage, new Outside(clock: $this->clock));
        $first = $store->install($this->databaseForm());
        $config = file_get_contents($this->storage . '/config.php');
        $first->settings->set('mail_domain', 'x.test');
        // A double click of the same person goes on with the same setup.
        $again = $store->install($this->databaseForm());
        self::assertSame($first->signature('setup', ''), $again->signature('setup', ''));
        self::assertSame('x.test', $again->settings->get('mail_domain'));
        try {
            $store->install([...$this->databaseForm(), 'host' => $this->databaseForm()['host'] . ' ']);
            self::fail('The second setup replaced the first one.');
        } catch (InvalidInput $problem) {
            self::assertStringContainsString('in einem anderen Browser begonnen', $problem->getMessage());
        }
        self::assertSame($config, file_get_contents($this->storage . '/config.php'));
        self::assertSame('x.test', $first->settings->get('mail_domain'));
    }

    public function testASlowRequestCannotFinishAfterTheHour(): void
    {
        $store = new SetupStore(dirname(__DIR__, 2), $this->storage, new Outside(clock: $this->clock));
        $this->clock->now += 3_601_000;
        try {
            $store->install($this->databaseForm());
            self::fail('The setup was still possible.');
        } catch (InvalidInput $problem) {
            self::assertStringContainsString('vor mehr als einer Stunde', $problem->getMessage());
        }
        self::assertFileDoesNotExist($this->storage . '/config.php');
    }

    public function testNobodyElseOnTheServerCanReadTheFiles(): void
    {
        $root = $this->storage . '/kopie';
        mkdir($root . '/public', 0777, true);
        mkdir($root . '/storage');
        copy(dirname(__DIR__, 2) . '/public/index.php', $root . '/public/index.php');
        foreach (['vendor', 'templates', 'migrations'] as $folder) {
            symlink(dirname(__DIR__, 2) . '/' . $folder, "$root/$folder");
        }
        $new = $this->rightsAfterRequest($root);
        chmod("$root/storage/error.log", 0644); // like a file from an earlier version
        $old = $this->rightsAfterRequest($root);
        array_map(unlink(...), ["$root/storage/config.php", "$root/storage/error.log", "$root/public/index.php"]);
        array_map(unlink(...), ["$root/vendor", "$root/templates", "$root/migrations"]);
        array_map(rmdir(...), ["$root/storage", "$root/public", $root]);
        $private = ['config.php' => '600', 'error.log' => '600', 'umask' => '77'];
        self::assertSame([$private, $private], [$new, $old]);
    }

    /** @return array<string, string> rights of the files after step 1 of the setup, run as its own process */
    private function rightsAfterRequest(string $root): array
    {
        $code = 'umask(0022); $_POST = json_decode($argv[1], true); $_SERVER = [...$_SERVER, "HTTPS" => "on",'
            . '"REQUEST_METHOD" => "POST", "REQUEST_URI" => "/setup"]; ob_start();'
            . 'require $argv[2] . "/public/index.php"; ob_end_clean(); error_log("probe"); echo decoct(umask());';
        $run = proc_open(
            [PHP_BINARY, '-r', $code, '--', json_encode($this->databaseForm(), JSON_THROW_ON_ERROR), $root],
            [1 => ['pipe', 'w']],
            $pipes,
        );
        self::assertNotFalse($run);
        $output = (string) stream_get_contents($pipes[1]);
        self::assertSame(0, proc_close($run));
        clearstatcache();
        $rights = fn (string $file): string => decoct((int) fileperms("$root/storage/$file") & 0777);

        return [
            'config.php' => $rights('config.php'),
            'error.log' => $rights('error.log'),
            'umask' => substr($output, -2),
        ];
    }
}
