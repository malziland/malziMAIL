<?php

declare(strict_types=1);

namespace Malzimail\Admin;

use Malzimail\App\Services;
use Malzimail\Configuration\Form;
use Malzimail\Configuration\GoogleForm;
use Malzimail\Configuration\InvalidInput;
use Malzimail\Configuration\MailboxForm;
use Malzimail\Http\Request;
use Malzimail\Http\Response;
use Malzimail\View\Fields;
use Malzimail\View\View;

/** Changes after the setup: mailbox and Google access. */
final readonly class SettingsController
{
    private const array TITLES = [
        'mailbox' => 'Postfach',
        'google' => 'Google-Zugang',
    ];

    public function __construct(private Services $services, private View $view)
    {
    }

    /** @return Response|null null when the path is none of these pages */
    public function handle(Request $request): ?Response
    {
        $page = substr($request->path(), strlen('/admin/'));
        $form = match ($page) {
            'mailbox' => new MailboxForm($this->services),
            'google' => new GoogleForm($this->services),
            default => null,
        };
        if ($form === null) {
            return null;
        }
        if (!$request->isPost()) {
            return $this->page($page, $form->saved(), '');
        }
        try {
            $form->save($request);
        } catch (InvalidInput $problem) {
            return $this->page($page, self::entered($form, $request), $problem->getMessage());
        }

        return Flash::redirect($page === 'mailbox' ? Flash::MAILBOX : Flash::GOOGLE);
    }

    /** @return array<string, string> */
    private static function entered(Form $form, Request $request): array
    {
        $names = array_keys($form->saved());

        return array_combine($names, array_map($request->form(...), $names));
    }

    /** @param array<string, string> $values */
    private function page(string $page, array $values, string $error): Response
    {
        $title = self::TITLES[$page] . ' ändern';
        $html = $this->view->page($title, 'admin/' . $page, [
            'title' => $title,
            'error' => $error,
            'fields' => new Fields($values),
            'mailDomain' => $this->services->mailbox->domain(),
        ]);

        return Response::html($html, $error === '' ? 200 : 400);
    }
}
