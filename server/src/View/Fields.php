<?php

declare(strict_types=1);

namespace Malzimail\View;

/** Form fields that all look alike: name, required or optional, short explanation, input. */
final readonly class Fields
{
    /** @param array<string, string> $values field name => value to show */
    public function __construct(private array $values)
    {
    }

    /**
     * Label, hint and attributes are fixed texts of the templates and may contain HTML.
     *
     * @param array<string, string|true> $attributes e.g. ['type' => 'password', 'optional' => true]
     */
    public function input(string $name, string $label, string $hint, array $attributes = []): string
    {
        $isSecret = ($attributes['type'] ?? '') === 'password';
        $html = '';
        $isOptional = isset($attributes['optional']);
        unset($attributes['optional']);
        if (!$isOptional) {
            $attributes['required'] = true;
        }
        foreach ($attributes as $key => $text) {
            $html .= $text === true ? " $key" : " $key=\"$text\"";
        }

        return self::label($name, $label, $hint, $isOptional)
            . "<input id=\"$name\" name=\"$name\"$html value=\"" . ($isSecret ? '' : $this->value($name))
            . '" class="input input--mb14">';
    }

    public static function label(string $name, string $label, string $hint, bool $isOptional = false): string
    {
        return "<label class=\"field-label\" for=\"$name\">$label "
            . ($isOptional ? '<span class="tag">freiwillig</span>' : '<span class="tag tag--must">Pflicht</span>')
            . "</label><p class=\"muted field-hint\">$hint</p>";
    }

    /** The value, safe for HTML. */
    public function value(string $name): string
    {
        return htmlspecialchars($this->values[$name] ?? '', ENT_QUOTES | ENT_HTML5);
    }
}
