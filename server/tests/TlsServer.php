<?php

declare(strict_types=1);

namespace Malzimail\Tests;

use PHPUnit\Framework\Assert;

/** A real TLS server on this computer with a certificate of its own, in a separate process. */
final class TlsServer
{
    /** Reports its port, then every connection before the encryption starts. */
    private const string CODE = <<<'PHP'
        $context = stream_context_create(['ssl' => ['local_cert' => $argv[1]]]);
        $server = stream_socket_server('tcp://127.0.0.1:0', context: $context);
        echo explode(':', stream_socket_get_name($server, false))[1], "\n";
        while (($client = stream_socket_accept($server, -1)) !== false) {
            echo "connected\n";
            if (@stream_socket_enable_crypto($client, true, STREAM_CRYPTO_METHOD_TLS_SERVER) === true) {
                fwrite($client, base64_decode($argv[2]));
                @fgets($client);
            }
            fclose($client);
        }
        PHP;

    public readonly int $port;

    /** @var resource */
    private $process;

    /** @var resource */
    private $output;

    /** @param string $greeting sent to every client as soon as the encryption works */
    public function __construct(string $certificate, string $greeting)
    {
        $command = [PHP_BINARY, '-r', self::CODE, '--', $certificate, base64_encode($greeting)];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        Assert::assertIsResource($process);
        $this->process = $process;
        $this->output = $pipes[1];
        $this->port = (int) fgets($this->output);
        Assert::assertGreaterThan(0, $this->port);
    }

    /** Waits for a client; without this a refusal could also mean that nobody got here. */
    public function assertWasReached(): void
    {
        $ready = [$this->output];
        $none = null;
        Assert::assertSame(1, stream_select($ready, $none, $none, 10), 'No connection arrived at the server.');
        Assert::assertSame("connected\n", fgets($this->output));
    }

    public function stop(): void
    {
        proc_terminate($this->process);
        fclose($this->output);
        proc_close($this->process);
    }

    /** Writes a self-signed certificate for this host name, together with its key. */
    public static function certificate(string $file, string $host): void
    {
        $config = $file . '.cnf';
        file_put_contents($config, "[req]\ndistinguished_name=dn\n[dn]\n[ext]\nsubjectAltName=DNS:$host\n");
        $options = ['config' => $config, 'x509_extensions' => 'ext', 'digest_alg' => 'sha256'];
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        Assert::assertNotFalse($key);
        openssl_pkey_export($key, $privatePart);
        Assert::assertIsString($privatePart);
        $request = openssl_csr_new(['commonName' => $host], $key, $options);
        Assert::assertInstanceOf(\OpenSSLCertificateSigningRequest::class, $request);
        $certificate = openssl_csr_sign($request, null, $privatePart, 2, $options);
        Assert::assertNotFalse($certificate);
        openssl_x509_export($certificate, $publicPart);
        Assert::assertIsString($publicPart);
        file_put_contents($file, $publicPart . $privatePart);
        unlink($config);
    }
}
