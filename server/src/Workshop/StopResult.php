<?php

declare(strict_types=1);

namespace Malzimail\Workshop;

use Malzimail\Google\RemovalResult;

final readonly class StopResult
{
    public function __construct(private int $reset, private RemovalResult $google)
    {
    }

    /** @return array<string, mixed> answer for admin.js */
    public function toArray(): array
    {
        return [
            'ok' => true,
            'deleted' => $this->google->deleted,
            'failed' => $this->google->failed,
            'reset' => $this->reset,
            'googleError' => $this->google->unreachable,
            'message' => $this->message(),
        ];
    }

    private function message(): string
    {
        $failed = match ($this->google->failed) {
            0 => '',
            1 => ' 1 Google-Konto konnte noch nicht gelöscht werden. Das wird beim nächsten Aufräumen erneut versucht.',
            default => ' ' . $this->google->failed . ' Google-Konten konnten noch nicht gelöscht werden. '
                . 'Das wird beim nächsten Aufräumen erneut versucht.',
        };
        $deleted = $this->google->deleted === 1 ? '1 Google-Konto' : $this->google->deleted . ' Google-Konten';

        return "Workshop gestoppt. Alle Mails und $deleted gelöscht, der Workshop-Link ist ungültig.$failed";
    }
}
