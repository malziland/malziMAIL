<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Tests\WebTestCase;

final class WorkshopStartTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
    }

    public function testASecondStartChangesNothing(): void
    {
        $token = $this->startWorkshop();
        $address = self::data($this->call('/api/address', ['x' => '1'], self::access('', $token)))['address'];
        self::assertIsString($address);
        self::assertSame($token, $this->startWorkshop());
        self::assertSame(200, $this->call('/api/messages', [], self::access($address, $token))->status);
        self::assertTrue($this->services()->workshops->find($token)?->isRunning($this->clock->now));
        self::assertSame(1, $this->database->number('SELECT COUNT(*) FROM workshops'));
    }

    public function testSimultaneousStartsCreateOneWorkshop(): void
    {
        $code = 'require $argv[1] . "/vendor/autoload.php";'
            . '$config = Malzimail\App\Config::load($argv[2]);'
            . '$database = Malzimail\Database\Database::connect(...array_values($config->database));'
            . '$control = (new Malzimail\App\Services($config, $database, new Malzimail\App\Outside()))->workshop();'
            . 'echo "ready\n"; fgets(STDIN); $control->start(); echo "done\n";';
        $command = [PHP_BINARY, '-r', $code, '--', dirname(__DIR__, 2), $this->storage . '/config.php'];
        $running = [];
        for ($i = 0; $i < 8; $i++) {
            $process = proc_open($command, [['pipe', 'r'], ['pipe', 'w'], ['file', '/dev/null', 'w']], $pipes);
            self::assertIsResource($process);
            $running[] = [$process, $pipes[0], $pipes[1]];
        }
        foreach ($running as [, , $output]) {
            self::assertSame("ready\n", fgets($output));
        }
        foreach ($running as [, $input]) {
            fwrite($input, "go\n");
        }
        foreach ($running as [$process, , $output]) {
            self::assertSame("done\n", fgets($output));
            proc_close($process);
        }
        self::assertSame(1, $this->database->number('SELECT COUNT(*) FROM workshops'));
    }
}
