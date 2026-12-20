<?php

declare(strict_types=1);

namespace Malzimail\View;

/** Renders PHP templates. Templates escape every value with $e(). */
final readonly class View
{
    public function __construct(private string $directory)
    {
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = []): string
    {
        $e = static fn (string|int|null $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5);
        $include = fn (string $part): string => $this->render($part, $data);
        $file = $this->directory . '/' . $template . '.php';
        $run = static function () use ($file, $data, $e, $include): string {
            extract($data, EXTR_SKIP);
            ob_start();
            try {
                require $file;
                return (string) ob_get_contents();
            } finally {
                ob_end_clean();
            }
        };

        return $run();
    }

    /** @param array<string, mixed> $data */
    public function page(string $title, string $template, array $data = []): string
    {
        return $this->render('layout', [
            'title' => $title,
            'content' => $this->render($template, $data),
            'home' => str_starts_with($template, 'admin/') && $template !== 'admin/login' ? '/admin' : '/',
            'isLegal' => str_starts_with($template, 'legal/'),
        ]);
    }

    /** A finished page without dynamic parts. */
    public function staticPage(string $name): string
    {
        $html = file_get_contents($this->directory . '/' . $name . '.html');
        if ($html === false) {
            throw new \RuntimeException("Page $name is missing.");
        }

        return $html;
    }
}
