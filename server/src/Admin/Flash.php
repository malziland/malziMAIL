<?php

declare(strict_types=1);

namespace Malzimail\Admin;

use Malzimail\App\Services;
use Malzimail\Http\Request;
use Malzimail\Http\Response;

/** Short message after an action. The URL only names it, the text always comes from here. */
final readonly class Flash
{
    public const string MAILBOX = 'mailbox';
    public const string GOOGLE = 'google';
    public const string PASSWORD = 'password';
    public const string UNKNOWN = 'unknown';

    /** admin.js opens it when not everything could be deleted. */
    private const string STOP = 'stop';
    private const string STOP_TEXT = 'stop_message';

    private const array TEXTS = [
        self::MAILBOX => 'Postfach gespeichert.',
        self::GOOGLE => 'Google-Zugang gespeichert.',
        self::PASSWORD => 'Passwort geändert.',
        self::UNKNOWN => 'Unbekannte Aktion.',
    ];

    public function __construct(private Services $services)
    {
    }

    public static function redirect(string $name): Response
    {
        return Response::redirect('/admin?flash=' . $name);
    }

    /** @param array<string, mixed> $result of the stop; kept until it was shown once */
    public function keep(array $result): void
    {
        $isComplete = $result['googleError'] === false && $result['failed'] === 0;
        $text = is_string($result['message']) && !$isComplete ? $result['message'] : '';
        $this->services->settings->set(self::STOP_TEXT, $text);
    }

    public function text(Request $request): string
    {
        $name = $request->query('flash');
        if ($name !== self::STOP) {
            return self::TEXTS[$name] ?? '';
        }
        $text = $this->services->settings->get(self::STOP_TEXT);
        $this->services->settings->delete(self::STOP_TEXT);

        return $text;
    }
}
