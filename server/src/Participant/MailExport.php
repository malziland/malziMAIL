<?php

declare(strict_types=1);

namespace Malzimail\Participant;

use Malzimail\Http\Response;
use Malzimail\Mail\MessageRepository;

/**
 * All mails of an address as one JSON file. Mail by mail goes into a temporary file, because all
 * together can need more memory than there is. Nothing is sent before the file is complete, so an
 * error leads to an error message and never to half a file.
 */
final readonly class MailExport
{
    public function __construct(private MessageRepository $messages)
    {
    }

    /**
     * @param array{address: string, ...} $about
     * @param list<int> $ids
     */
    public function answer(array $about, array $ids): Response
    {
        $file = self::namelessFile();
        $count = 0;
        foreach ($ids as $id) {
            $mail = $this->messages->complete($id, $about['address']);
            if ($mail !== null) {
                self::write($file, ($count === 0 ? '' : ',') . Response::json($mail)->body);
                $count++;
            }
        }
        self::write($file, ']}');
        $start = Response::json([...$about, 'message_count' => $count, 'messages' => []]);

        // The list is still open: its content and the end are in the file.
        return new Response(substr($start->body, 0, -2), $start->status, $start->headers)->withFile($file);
    }

    /**
     * Its name is removed at once. The content stays usable until the end, and the system frees it
     * even when the web host ends the program during a slow download.
     *
     * @return resource
     */
    private static function namelessFile(): mixed
    {
        // Some web hosts let a program create files in the general folder, but not remove them.
        $path = tempnam(dirname(__DIR__, 2) . '/storage', 'export');
        $file = $path === false ? false : fopen($path, 'w+');
        if ($path === false || $file === false || !unlink($path)) {
            throw new \RuntimeException('No temporary file could be created.');
        }

        return $file;
    }

    /** @param resource $file */
    private static function write(mixed $file, string $text): void
    {
        if (fwrite($file, $text) !== strlen($text)) {
            throw new \RuntimeException('The temporary file could not be written.');
        }
    }
}
