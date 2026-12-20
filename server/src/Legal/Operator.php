<?php

declare(strict_types=1);

namespace Malzimail\Legal;

/** Who runs this instance, read from the text file the operator fills in. */
final readonly class Operator
{
    /** Labels with a fixed place on the pages; every other line is listed in the imprint. */
    private const array LABELS = [
        'Name des Dienstes', 'Vor- und Nachname', 'Straße und Hausnummer', 'PLZ', 'Ort', 'Land',
        'Kontakt-E-Mail', 'Webhoster', 'Stand', 'Firma', 'Funktion',
    ];

    /** @param array<string, string> $values label => value */
    private function __construct(private array $values)
    {
    }

    public static function fromFile(string $file): self
    {
        $text = is_file($file) ? (string) file_get_contents($file) : '';
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        $values = [];
        foreach (explode("\n", str_replace("\r", "\n", ltrim($text, "\u{FEFF}"))) as $line) {
            [$label, $value] = array_map(trim(...), [...explode(':', $line, 2), '']);
            if ($value !== '' && !str_starts_with($label, '#')) {
                $values[$label] = $value;
            }
        }

        return new self($values);
    }

    public function get(string $label): string
    {
        return $this->values[$label] ?? '';
    }

    /** Missing entries stay visible as a gap, e.g. "[Ort]". */
    public function required(string $label): string
    {
        return $this->values[$label] ?? "[$label]";
    }

    /** All further lines, e.g. "UID: ATU12345678". */
    public function furtherLines(): string
    {
        $lines = [];
        foreach (array_diff_key($this->values, array_flip(self::LABELS)) as $label => $value) {
            $lines[] = "$label: $value";
        }

        return implode("\n", $lines);
    }
}
