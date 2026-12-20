<?php

declare(strict_types=1);

namespace Malzimail\Setup;

use Malzimail\Admin\AdminSession;
use Malzimail\Admin\LoginGuard;
use Malzimail\App\Services;
use Malzimail\Configuration\InvalidInput;
use Malzimail\Http\Request;
use Malzimail\Http\Response;
use Malzimail\View\Fields;
use Malzimail\View\View;

/** The four setup pages. Locks itself when the last step is done. */
final readonly class SetupController
{
    private const string COOKIE = 'mzm_setup';
    private const int COOKIE_SECONDS = 86_400;
    private const array TEMPLATES = [1 => 'database', 'mailbox', 'password', 'google'];
    private const array TITLES = [
        1 => 'Datenbank',
        'E-Mail-Postfach',
        'Admin-Passwort',
        'Google-Zugang',
    ];

    public function __construct(private View $view, private SetupStore $store, private ?Services $services)
    {
    }

    public function handle(Request $request): Response
    {
        if ($request->path() !== '/setup') {
            return Response::redirect('/setup');
        }

        return $this->services === null ? $this->firstStep($request) : $this->laterStep($request, $this->services);
    }

    private function firstStep(Request $request): Response
    {
        if (!$this->store->isWindowOpen()) {
            return Response::html($this->view->page('Einrichtung gesperrt', 'setup/expired'), 403);
        }
        $problems = $this->store->webspaceProblems();
        if (!$request->isPost() || array_filter($problems, fn (string $text): bool => $text !== '') !== []) {
            return $this->page(1, $request, '', ['problems' => $problems]);
        }
        $access = [
            'host' => $request->form('host'),
            'name' => $request->form('name'),
            'user' => $request->form('user'),
            'password' => $request->password('password'),
        ];
        try {
            if (in_array('', $access, true)) {
                throw new InvalidInput('Bitte alle vier Felder ausfüllen.');
            }
            $services = $this->store->install($access);
        } catch (InvalidInput $problem) {
            return $this->page(1, $request, $problem->getMessage(), ['problems' => $problems]);
        }

        return Response::redirect('/setup')
            ->withCookie(self::COOKIE, $services->signature('setup', ''), self::COOKIE_SECONDS);
    }

    private function laterStep(Request $request, Services $services): Response
    {
        $session = new AdminSession($services);
        $isOwner = hash_equals($services->signature('setup', ''), $request->cookie(self::COOKIE));
        if (!$isOwner && !$session->isLoggedIn($request)) {
            return Response::html($this->view->page('Einrichtung läuft', 'setup/other-browser'), 403);
        }
        $steps = new SetupSteps($services);
        $current = $steps->current();
        $asked = (int) ($request->isPost() ? $request->form('step') : $request->query('step'));
        $step = $asked >= 2 && $asked <= $current ? $asked : $current;
        if (!$request->isPost()) {
            return $this->page($step, $request, '', ['stored' => $steps->saved()]);
        }
        try {
            $steps->save($step, $request);
        } catch (InvalidInput $problem) {
            return $this->page($step, $request, $problem->getMessage(), ['stored' => $steps->saved()]);
        }
        if ($step === 4) {
            $done = Response::html($this->view->page('Fertig eingerichtet', 'setup/done'));
            $loggedIn = $session->logIn($done->withCookie(self::COOKIE, '', 0));
            return (new LoginGuard($services))->welcome($request, $loggedIn);
        }
        $next = Response::redirect('/setup');

        return $step === 3 ? $session->logIn($next) : $next;
    }

    /** @param array{stored?: array<string, string>, problems?: array<string, string>} $extra */
    private function page(int $step, Request $request, string $error, array $extra): Response
    {
        $stored = $extra['stored'] ?? [];
        $html = $this->view->page('Dienst einrichten', 'setup/' . self::TEMPLATES[$step], [
            ...$extra,
            'step' => $step,
            'stepTitle' => self::TITLES[$step],
            'error' => $error,
            'mailDomain' => (string) preg_replace('/^www\.|:\d+$/', '', $request->header('host')),
            'fields' => new Fields($request->isPost() ? $request->texts() : $stored),
        ]);

        return Response::html($html, $error === '' ? 200 : 400);
    }
}
