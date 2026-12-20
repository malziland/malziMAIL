<?php

declare(strict_types=1);

namespace Malzimail\Mail;

use ZBateson\MailMimeParser\IMessage;
use ZBateson\MailMimeParser\Message as MimeMessage;
use ZBateson\MailMimeParser\Message\IMessagePart;

/** Reads one raw mail and finds out which of our addresses it was delivered to. */
final readonly class MessageParser
{
    /** Written by the receiving server; the topmost one is the newest. */
    private const array DELIVERY_HEADERS = ['envelope-to', 'x-original-to', 'delivered-to', 'x-envelope-to'];

    /**
     * Encrypted, all parts together stay below 2 MB. That fits into one database packet (16 MB by
     * default) and into the column of the subject (64 KB).
     */
    private const int MAX_SUBJECT_CHARACTERS = 1_000;
    private const int MAX_TEXT_BYTES = 262_144;
    private const int MAX_HTML_BYTES = 1_048_576;

    private const int READ_BYTES = 65_536;

    public function __construct(private string $domain)
    {
    }

    public function parse(string $raw): Message
    {
        $mime = MimeMessage::from($raw, false);
        $headers = self::headers($mime);

        return new Message(
            $this->recipients($headers),
            self::sender($headers),
            self::subject($mime),
            new Body(
                self::beginning($mime->getTextPart(), self::MAX_TEXT_BYTES),
                self::beginning($mime->getHtmlPart(), self::MAX_HTML_BYTES),
            ),
        );
    }

    /** @return array<string, list<string>> lower case name => raw values, topmost first */
    private static function headers(IMessage $mime): array
    {
        $headers = [];
        foreach ($mime->getRawHeaders() as [$name, $value]) {
            $headers[strtolower($name)][] = $value;
        }

        return $headers;
    }

    /**
     * @param array<string, list<string>> $headers
     * @return list<non-empty-list<string>>
     */
    private function recipients(array $headers): array
    {
        $values = array_map(fn (string $name): string => $headers[$name][0] ?? '', self::DELIVERY_HEADERS);
        $values[] = implode(',', [...$headers['to'] ?? [], ...$headers['cc'] ?? []]);
        $found = [];
        foreach ($values as $value) {
            $addresses = $this->ownAddresses($value);
            if ($addresses !== []) {
                $found[] = $addresses;
            }
        }

        return $found;
    }

    /** @return list<string> */
    private function ownAddresses(string $value): array
    {
        $pattern = '/(?<![\w.+-])[a-z0-9][a-z0-9._+-]*@' . preg_quote($this->domain, '/') . '(?![\w.-])/i';
        if (preg_match_all($pattern, $value, $matches) === false) {
            throw new \RuntimeException('The recipients could not be read.');
        }

        return array_values(array_unique(array_map(strtolower(...), $matches[0])));
    }

    /** @param array<string, list<string>> $headers */
    private static function sender(array $headers): string
    {
        foreach (['return-path', 'from'] as $name) {
            if (preg_match('/[^\s<>",;:]+@[^\s<>",;:]+/', $headers[$name][0] ?? '', $match) === 1) {
                return mb_substr(strtolower(mb_scrub($match[0], 'UTF-8')), 0, 320);
            }
        }

        return '';
    }

    private static function subject(IMessage $mime): ?string
    {
        $subject = $mime->getSubject();

        return $subject === null
            ? null
            : mb_substr(mb_scrub($subject, 'UTF-8'), 0, self::MAX_SUBJECT_CHARACTERS, 'UTF-8');
    }

    /** Reads no more than needed, and never ends in the middle of a character. */
    private static function beginning(?IMessagePart $part, int $maxBytes): ?string
    {
        if ($part === null) {
            return null;
        }
        // The library converts in pieces, which damages characters at the borders. UTF-8 needs no conversion.
        $isUtf8 = in_array(strtolower($part->getCharset() ?? ''), ['utf-8', 'utf8', 'us-ascii'], true);
        $stream = $isUtf8 ? $part->getBinaryContentStream() : $part->getContentStream();
        if ($stream === null) {
            return null;
        }
        $text = '';
        while (strlen($text) <= $maxBytes && !$stream->eof()) {
            $piece = $stream->read(self::READ_BYTES);
            if ($piece === '') {
                break;
            }
            $text .= $piece;
        }

        return mb_scrub(mb_strcut($text, 0, $maxBytes, 'UTF-8'), 'UTF-8');
    }
}
