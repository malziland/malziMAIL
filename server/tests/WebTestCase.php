<?php

declare(strict_types=1);

namespace Malzimail\Tests;

use Malzimail\Admin\SystemCheck;
use Malzimail\App\Config;
use Malzimail\App\Kernel;
use Malzimail\App\Outside;
use Malzimail\App\Services;
use Malzimail\Http\Request;
use Malzimail\Http\Response;
use Malzimail\Mail\ImapConnection;
use Malzimail\Mail\ImapConnector;

/** Drives the whole application like a browser, with a cookie jar. */
abstract class WebTestCase extends DatabaseTestCase
{
    protected const string PASSWORD = 'richtig langes passwort';

    protected const string OPERATOR = <<<'TEXT'
        # Ein Hinweis: zählt nicht
        Name des Dienstes: Kurs<post>
        Vor- und Nachname: Maria Muster
        Firma: Muster GmbH
        Straße und Hausnummer: Weg 1
        PLZ: 4020
        Ort: Linz
        Land: Österreich
        Kontakt-E-Mail: office@x.test
        Webhoster: Beispielhoster
        UID: ATU1
        FN: 2
        GISA:
        TEXT;

    protected FakeHttp $http;

    protected FakeImap $imap;

    protected FixedClock $clock;

    /** @var array<string, string> */
    protected array $cookies = [];

    protected string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->http = new FakeHttp();
        $this->imap = new FakeImap();
        // Setup is only open for an hour after the upload, so the tests take place right after it.
        $this->clock = new FixedClock((int) filectime(dirname(__DIR__) . '/public/index.php') * 1000);
        $this->storage = sys_get_temp_dir() . '/malzimail-' . bin2hex(random_bytes(6));
        mkdir($this->storage);
    }

    protected function adminPage(): string
    {
        $this->cookies = [];
        $this->call('/admin', ['password' => self::PASSWORD]);

        return $this->call('/admin')->body;
    }

    protected function tearDown(): void
    {
        foreach (['config.php', 'legal/angaben.txt', 'legal/datenschutz.php'] as $file) {
            @unlink($this->storage . '/' . $file);
        }
        @rmdir($this->storage . '/legal');
        rmdir($this->storage);
    }

    /**
     * @param array<string, string> $form sends a POST when not empty
     * @param array<string, string> $server
     */
    protected function call(string $url, array $form = [], array $server = []): Response
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $kernel = $this->kernel();
        $response = $kernel->handle(new Request($query, $form, $this->cookies, [
            'REQUEST_METHOD' => $form === [] ? 'GET' : 'POST',
            'REQUEST_URI' => $url,
            'HTTP_HOST' => 'x.test',
            'HTTPS' => 'on',
            'REMOTE_ADDR' => '192.0.2.7',
            ...$server,
        ]));
        $kernel->finish();
        foreach ($response->cookies as $cookie) {
            [$name, $value] = explode('=', explode(';', $cookie)[0], 2);
            $this->cookies[$name] = rawurldecode($value);
        }

        return $response;
    }

    /** @return array<string, string> headers with which the participant page identifies itself */
    protected static function access(string $address, string $token): array
    {
        return ['HTTP_X_MAIL_ADDRESS' => $address, 'HTTP_X_TRAINER_TOKEN' => $token];
    }

    /** Everything that the browser receives. */
    protected static function content(Response $response): string
    {
        return $response->body . ($response->file === null ? '' : stream_get_contents($response->file, offset: 0));
    }

    /** @return array<mixed> */
    protected static function data(Response $response): array
    {
        $data = json_decode(self::content($response), true);
        self::assertIsArray($data);

        return $data;
    }

    /** @return array{host: string, name: string, user: string, password: string} */
    protected function databaseForm(): array
    {
        $host = getenv('TEST_DB_HOST');

        return [
            'host' => $host === false ? '127.0.0.1:33911' : $host,
            'name' => 'malzimail_test',
            'user' => 'malzimail_test',
            'password' => 'local-test-only',
        ];
    }

    protected static function serviceAccountKey(): string
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        self::assertNotFalse($key);
        openssl_pkey_export($key, $pem);

        return json_encode(['client_email' => 'robot@x.test', 'private_key' => $pem], JSON_THROW_ON_ERROR);
    }

    /** A finished instance, logged in as admin. */
    protected function install(): void
    {
        $this->call('/setup', $this->databaseForm());
        $this->call('/setup', self::mailbox());
        $this->call('/setup', ['step' => '3', 'password' => self::PASSWORD, 'password2' => self::PASSWORD]);
        $done = $this->call('/setup', [
            'step' => '4',
            'subject' => 'admin@x.test',
            'google_domain' => 'x.test',
            'sa_key' => self::serviceAccountKey(),
        ]);
        self::assertStringContainsString('malziMAIL ist startklar', $done->body);
        $this->legalFile('angaben.txt', self::OPERATOR);
    }

    /** @return array<string, string> */
    protected static function mailbox(): array
    {
        return [
            'step' => '2',
            'domain' => 'x.test',
            'imap' => 'imap.x.test',
            'user' => '*@x.test',
            'password' => 'se"cret\\',
        ];
    }

    /** Puts a file where the operator keeps the legal texts. */
    protected function legalFile(string $name, string $content): void
    {
        if (!is_dir($this->storage . '/legal')) {
            mkdir($this->storage . '/legal');
        }
        file_put_contents($this->storage . '/legal/' . $name, $content);
    }

    /** @return array{string, string} state and text of a line of the system check, without the dot */
    protected function checkLine(string $name): array
    {
        $line = (new SystemCheck($this->services()))->lines()[$name];

        return [$line->state, str_replace('● ', '', $line->text)];
    }

    /** Starts a workshop and returns its link token. */
    protected function startWorkshop(): string
    {
        self::assertSame('/admin', $this->call('/admin', ['action' => 'activate'])->headers['location']);

        return $this->services()->settings->get('default_workshop_token');
    }

    protected function services(): Services
    {
        $config = Config::load($this->storage . '/config.php');
        self::assertNotNull($config);

        return new Services($config, $this->database, $this->outside());
    }

    private function kernel(): Kernel
    {
        return new Kernel(dirname(__DIR__), $this->storage, $this->outside());
    }

    protected function outside(): Outside
    {
        $connector = new class ($this->imap) extends ImapConnector {
            public function __construct(private readonly FakeImap $server)
            {
            }

            public function connect(string $host): ImapConnection
            {
                $this->server->reconnect();
                return $this->server;
            }
        };

        return new Outside($this->http, $connector, $this->clock);
    }
}
