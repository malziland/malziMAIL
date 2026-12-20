<?php

declare(strict_types=1);

namespace Malzimail\Legal;

use Malzimail\App\Services;
use Malzimail\Http\Request;
use Malzimail\Http\Response;
use Malzimail\View\View;

/** Legal pages, filled only with what the operator entered. */
final readonly class LegalController
{
    /** @param string $ownTexts folder with the operator's entries; a page there replaces our template */
    public function __construct(private Services $services, private View $view, private string $ownTexts)
    {
    }

    public function handle(Request $request): Response
    {
        [$title, $template] = match ($request->path()) {
            '/impressum' => ['Impressum', 'legal/impressum'],
            '/datenschutz' => ['Datenschutz', 'legal/datenschutz'],
            default => ['Nutzungsbedingungen', 'legal/nutzungsbedingungen'],
        };
        $data = $this->data($request);

        $name = basename($template);
        $text = is_file($this->ownTexts . '/' . $name . '.php')
            ? (new View($this->ownTexts))->render($name, ['c' => $data])
            : $this->view->render($template, ['c' => $data]);
        // The imprint is short enough without an overview.
        $contents = $template === 'legal/impressum' ? null : TableOfContents::from($text);

        return Response::html($this->view->page($title . ' – ' . $data['serviceName'], 'legal/page', [
            'text' => $contents->html ?? $text,
            'entries' => $contents->entries ?? [],
        ]));
    }

    /** @return array<string, string|int|bool> */
    private function data(Request $request): array
    {
        $operator = Operator::fromFile($this->ownTexts . '/angaben.txt');
        $person = $operator->required('Vor- und Nachname');
        $role = $operator->get('Funktion');

        return [
            'serviceName' => $operator->required('Name des Dienstes'),
            'mailDomain' => $this->services->mailbox->domain(),
            'name' => $operator->get('Firma') !== '' ? $operator->get('Firma') : $person,
            'owner' => $person,
            'role' => $role !== '' ? $role : 'Inhaber',
            'place' => $operator->required('Straße und Hausnummer') . ', ' . $operator->required('PLZ') . ' '
                . $operator->required('Ort') . ', ' . $operator->required('Land'),
            'email' => $operator->required('Kontakt-E-Mail'),
            'extra' => $operator->furtherLines(),
            'host' => $operator->required('Webhoster'),
            'legalDate' => $operator->required('Stand'),
            'hours' => $this->services->settings->ttlHours(),
            'google' => $this->services->google->isSetUp(),
            'site' => $request->origin(),
        ];
    }
}
