<?php

declare(strict_types=1);

namespace Malzimail\Participant;

use Malzimail\App\Services;
use Malzimail\Http\Response;
use Malzimail\Security\Cipher;

/**
 * Shows the HTML of a mail as its own document with its own strict policy. A frame cannot
 * send headers, so its URL carries a ticket: encrypted, valid for a minute, for one mail.
 */
final readonly class MailFrame
{
    public const string PATH = '/api/frame/';

    private const int VALID_MS = 60_000;

    /** Mail HTML comes from strangers: no scripts, no external content, own sandbox. */
    private const string POLICY = "sandbox allow-popups allow-popups-to-escape-sandbox; default-src 'none'; "
        . "style-src 'unsafe-inline'; img-src data: blob:; font-src data:; frame-ancestors 'self';";

    private Cipher $cipher;

    public function __construct(private Services $services)
    {
        $this->cipher = new Cipher($services->signature('mail-frame', ''), 'mail-frame');
    }

    public function url(int $id, string $address): string
    {
        $until = $this->services->clock->nowMs() + self::VALID_MS;

        return self::PATH . bin2hex($this->cipher->encrypt("$until $id $address"));
    }

    /** Every ticket that cannot be used gets the same answer. */
    public function show(string $ticket): Response
    {
        $sealed = ctype_xdigit($ticket) && strlen($ticket) % 2 === 0 ? (string) hex2bin($ticket) : '';
        $parts = explode(' ', $this->cipher->decrypt($sealed), 3);
        $now = $this->services->clock->nowMs();
        if (count($parts) !== 3 || (int) $parts[0] <= $now) {
            throw new ApiError('unknown', 404);
        }
        $isActive = $this->services->addresses->find($parts[2])?->isActive($now) === true;
        $mail = $isActive ? $this->services->messages->find((int) $parts[1], $parts[2]) : null;
        if ($mail === null) {
            throw new ApiError('unknown', 404);
        }

        return Response::html(MailHtml::harmless((string) $mail['html_body']))->withHeaders([
            'content-security-policy' => self::POLICY,
            'x-frame-options' => 'SAMEORIGIN',
            'referrer-policy' => 'no-referrer',
            'x-dns-prefetch-control' => 'off',
        ]);
    }
}
