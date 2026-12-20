<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Http\Response;
use Malzimail\Mail\Body;
use Malzimail\Mail\Message;
use Malzimail\Mail\StoredMeta;
use Malzimail\Tests\WebTestCase;

/** The export works with many large mails, and is either complete or an error message. */
final class ExportTest extends WebTestCase
{
    private string $token;

    private string $address;

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        $this->token = $this->startWorkshop();
        $address = self::data($this->call('/api/address', ['x' => '1'], self::access('', $this->token)))['address'];
        self::assertIsString($address);
        $this->address = $address;
    }

    public function testTheFileHasTheKnownFormat(): void
    {
        self::assertSame($this->expected([]), self::content($this->export()));
        $this->store(1, "Größe / \"1\"", '<b>x</b>');
        $this->store(2, 'Zwei', '');
        $mail = ['id' => 0, 'from_addr' => 's@y.test', 'subject' => "Größe / \"1\"", 'text_body' => 'Text',
            'html_body' => '<b>x</b>', 'raw_size' => 10, 'received_at' => 1];
        $ids = $this->services()->messages->ids($this->address, 10);
        $mails = [
            [...$mail, 'id' => $ids[0]],
            [...$mail, 'id' => $ids[1], 'subject' => 'Zwei', 'html_body' => '', 'received_at' => 2],
        ];
        $export = $this->export();
        self::assertSame($this->expected($mails), self::content($export));
        self::assertSame('application/json; charset=utf-8', $export->headers['content-type']);
        self::assertSame('no-store', $export->headers['cache-control']);
    }

    public function testManyLargeMailsNeedLittleMemory(): void
    {
        $html = str_repeat('<p>x</p>', 131_072);
        for ($i = 1; $i <= 20; $i++) {
            $this->store($i, "Mail $i", $html);
        }
        unset($html);
        memory_reset_peak_usage();
        $before = memory_get_usage();
        $export = $this->export();
        self::assertLessThan(12_000_000, memory_get_peak_usage() - $before);
        $data = self::data($export);
        self::assertSame(20, $data['message_count']);
        self::assertIsArray($data['messages']);
        self::assertCount(20, $data['messages']);
    }

    public function testTheFileHasNoNameThatCouldBeLeftBehind(): void
    {
        $this->store(1, 'Eins', str_repeat('x', 900_000));
        $this->store(2, 'Zwei', str_repeat('x', 900_000));
        $this->store(3, 'Drei', str_repeat('x', 900_000));
        $file = $this->export()->file;
        self::assertIsResource($file);
        $about = stream_get_meta_data($file);
        self::assertSame('STDIO', $about['stream_type']); // php://temp hides the name of its file
        self::assertFileDoesNotExist($about['uri'] ?? '');
        self::assertGreaterThan(2_700_000, fstat($file)['size'] ?? 0);
    }

    public function testAFailureIsAnErrorMessageAndNotHalfAFile(): void
    {
        $this->store(1, 'Eins', '');
        // The list of the mails can still be read, their content cannot.
        $this->database->execute('ALTER TABLE messages RENAME COLUMN raw_size TO raw_size_away');
        try {
            $export = $this->quietly($this->export(...));
        } finally {
            $this->database->execute('ALTER TABLE messages RENAME COLUMN raw_size_away TO raw_size');
        }
        self::assertSame([500, '{"error":"internal"}'], [$export->status, self::content($export)]);
    }

    public function testBodyAndFileAreSentAsOne(): void
    {
        $code = 'require $argv[1]; $file = fopen("php://temp", "w+");'
            . 'for ($i = 0; $i < 320; $i++) { fwrite($file, str_repeat("x", 65536)); }'
            . '(new Malzimail\Http\Response("Anfang "))->withFile($file)->send();'
            . 'ob_end_flush(); echo memory_get_peak_usage() < 10_000_000 ? " wenig" : " viel";';
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        $command = [PHP_BINARY, '-d', 'output_buffering=4096', '-r', $code, '--', $autoload];
        $run = proc_open($command, [1 => ['pipe', 'w']], $pipes);
        self::assertNotFalse($run);
        $output = (string) stream_get_contents($pipes[1]);
        self::assertSame(7 + 320 * 65_536 + 6, strlen($output));
        self::assertSame(['Anfang x', 'x wenig'], [substr($output, 0, 8), substr($output, -7)]);
        self::assertSame(0, proc_close($run));
    }

    /** @param list<array<string, int|string>> $mails */
    private function expected(array $mails): string
    {
        return Response::json([
            'address' => $this->address,
            'address_created_at' => $this->clock->now,
            'address_expires_at' => $this->clock->now + 48 * 3_600_000,
            'exported_at' => $this->clock->now,
            'message_count' => count($mails),
            'messages' => $mails,
        ])->body;
    }

    private function store(int $number, string $subject, string $html): void
    {
        $message = new Message([], 's@y.test', $subject, new Body('Text', $html));
        $this->services()->messages->store("77:$number", $this->address, $message, new StoredMeta(10, $number));
    }

    private function export(): Response
    {
        return $this->call('/api/export', [], self::access($this->address, $this->token));
    }
}
