<?php

declare(strict_types=1);

namespace Malzimail\Google;

/** Outcome of "Verbindung testen". */
final readonly class ConnectionTest
{
    public function __construct(
        public bool $ok,
        public string $step = '',
        public int $status = 0,
        public string $detail = '',
    ) {
    }

    public function summary(): string
    {
        if ($this->ok) {
            return 'Verbindung erfolgreich getestet ✓';
        }
        $parts = array_filter([$this->step, $this->status > 0 ? 'HTTP ' . $this->status : ''], fn ($p) => $p !== '');

        return 'Verbindung fehlgeschlagen' . ($parts === [] ? '' : ' (' . implode(' · ', $parts) . ')') . '.';
    }
}
