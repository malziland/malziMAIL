<?php

declare(strict_types=1);

namespace Malzimail\Tests\Unit;

use Malzimail\Tests\TlsServer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The connections to the mail server and to Google accept only a trusted certificate with the right
 * name. Every case is a real connection; the clients run in their own process, because PHP reads the
 * list of trusted certificates only at the start.
 */
final class CertificateTest extends TestCase
{
    /** The port of mail servers is fixed, so only the port is exchanged on the way to the real function. */
    private const string IMAP = <<<'PHP'
        namespace Malzimail\Mail;
        function stream_socket_client(string $address, &$code, &$reason, ...$others)
        {
            $local = str_replace(':993', ':' . $GLOBALS['argv'][2], $address);
            return \stream_socket_client($local, $code, $reason, ...$others);
        }
        require $argv[1] . '/vendor/autoload.php';
        try {
            echo 'accepted ' . (new TlsImapConnection('localhost'))->readLine();
        } catch (ImapFailure $failure) {
            echo 'refused ' . $failure->getMessage();
        }
        PHP;

    private const string HTTPS = <<<'PHP'
        require $argv[1] . '/vendor/autoload.php';
        try {
            $client = new Malzimail\Http\CurlHttpClient();
            echo 'accepted ' . $client->send('GET', 'https://localhost:' . $argv[2] . '/', [])->body;
        } catch (Malzimail\Http\HttpFailure $failure) {
            echo 'refused ' . $failure->getMessage();
        }
        PHP;

    private string $directory;

    private ?TlsServer $server = null;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/malzimail-tls-' . bin2hex(random_bytes(6));
        mkdir($this->directory);
        TlsServer::certificate($this->directory . '/localhost.pem', 'localhost');
        TlsServer::certificate($this->directory . '/other.pem', 'other.test');
    }

    protected function tearDown(): void
    {
        $this->server?->stop();
        array_map(unlink(...), array_map(strval(...), (array) glob($this->directory . '/*')));
        rmdir($this->directory);
    }

    /** @return array<string, array{string, string}> client code, greeting of the server */
    public static function clients(): array
    {
        return [
            'mail server' => [self::IMAP, "* OK ready\r\n"],
            'Google' => [self::HTTPS, "HTTP/1.1 200 OK\r\nContent-Length: 10\r\nConnection: close\r\n\r\n* OK ready"],
        ];
    }

    #[DataProvider('clients')]
    public function testATrustedCertificateWithTheRightNameIsAccepted(string $client, string $greeting): void
    {
        self::assertSame('accepted * OK ready', $this->connect($client, $greeting, 'localhost', 'localhost'));
    }

    #[DataProvider('clients')]
    public function testASelfSignedCertificateIsRefused(string $client, string $greeting): void
    {
        self::assertStringStartsWith('refused ', $this->connect($client, $greeting, 'localhost', 'other'));
    }

    #[DataProvider('clients')]
    public function testATrustedCertificateForAnotherNameIsRefused(string $client, string $greeting): void
    {
        self::assertStringStartsWith('refused ', $this->connect($client, $greeting, 'other', 'other'));
    }

    public function testGoogleCannotSendTheKeyElsewhere(): void
    {
        $moved = "HTTP/1.1 302 Found\r\nLocation: /elsewhere\r\nContent-Length: 5\r\nConnection: close\r\n\r\nmoved";
        self::assertSame('accepted moved', $this->connect(self::HTTPS, $moved, 'localhost', 'localhost'));
    }

    private function connect(string $client, string $greeting, string $shown, string $trusted): string
    {
        $this->server = new TlsServer("{$this->directory}/$shown.pem", $greeting);
        $list = "{$this->directory}/$trusted.pem";
        $command = [PHP_BINARY, '-d', "openssl.cafile=$list", '-d', "curl.cainfo=$list", '-r', $client, '--'];
        $process = proc_open(
            [...$command, dirname(__DIR__, 2), (string) $this->server->port],
            [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
        );
        self::assertIsResource($process);
        $output = (string) stream_get_contents($pipes[1]);
        self::assertSame(0, proc_close($process), $output);
        $this->server->assertWasReached();

        return $output;
    }
}
