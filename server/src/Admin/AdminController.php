<?php

declare(strict_types=1);

namespace Malzimail\Admin;

use Malzimail\App\Services;
use Malzimail\Http\Request;
use Malzimail\Http\Response;
use Malzimail\View\Fields;
use Malzimail\View\View;

final readonly class AdminController
{
    private const string TOO_MANY = 'Zu viele Fehlversuche. Bitte warte eine Minute und versuche es dann erneut.';

    private AdminSession $session;

    private Dashboard $dashboard;

    private LoginGuard $guard;

    private Flash $flash;

    public function __construct(private Services $services, private View $view)
    {
        $this->session = new AdminSession($services);
        $this->dashboard = new Dashboard($services, $view);
        $this->guard = new LoginGuard($services);
        $this->flash = new Flash($services);
    }

    public function handle(Request $request): Response
    {
        $path = $request->path();
        if ($path === '/admin/logout') {
            return $this->logOut($request);
        }
        if (!$this->session->isLoggedIn($request)) {
            return $this->logIn($request);
        }
        if ($path === '/admin/password') {
            return $this->password($request);
        }
        $settings = (new SettingsController($this->services, $this->view))->handle($request);
        if ($settings !== null) {
            return $settings;
        }
        if ($request->isPost()) {
            return $this->action($request);
        }
        if ($request->query('fragment') === 'google-count') {
            $this->services->mailSync()->run();

            return Response::json($this->dashboard->liveStatus());
        }

        return $this->dashboard->show($request, $this->flash->text($request));
    }

    private function logIn(Request $request): Response
    {
        if (!$request->isPost()) {
            return $this->loginPage('', 200);
        }
        if ($request->form('action') !== '') {
            return Response::text('Not authorized', 403);
        }
        if (!$this->guard->admits($request)) {
            return $this->loginPage(self::TOO_MANY, 429);
        }
        if (!$this->session->verify($request->password('password'))) {
            return $this->loginPage('Falsches Passwort.', 401);
        }

        return $this->guard->welcome($request, $this->session->logIn(Response::redirect('/admin')));
    }

    /** Only with the button: a link on another page must not be able to do it. */
    private function logOut(Request $request): Response
    {
        $response = Response::redirect('/admin');

        return $request->isPost() && $this->session->isLoggedIn($request)
            ? $this->session->logOut($response)
            : $response;
    }

    private function loginPage(string $error, int $status): Response
    {
        return Response::html($this->view->page('Admin – Login', 'admin/login', ['error' => $error]), $status);
    }

    private function password(Request $request): Response
    {
        $error = '';
        if ($request->isPost()) {
            $error = $this->changePassword($request);
            if ($error === null) {
                return $this->guard->welcome($request, $this->session->logIn(Flash::redirect(Flash::PASSWORD)));
            }
        }
        $html = $this->view->page('Passwort ändern', 'admin/password', [
            'error' => $error,
            'fields' => new Fields([]),
        ]);

        return Response::html($html, $error === '' ? 200 : 400);
    }

    /** @return string|null problem to show, null when the password was changed */
    private function changePassword(Request $request): ?string
    {
        if (!$this->guard->admits($request)) {
            return self::TOO_MANY;
        }

        return $this->session->verify($request->password('current'))
            ? $this->session->change($request->password('password'), $request->password('password2'))
            : 'Aktuelles Passwort falsch.';
    }

    private function action(Request $request): Response
    {
        switch ($request->form('action')) {
            case 'activate':
                $this->services->workshop()->start();
                return Response::redirect('/admin');
            case 'stop':
                $result = $this->services->workshop()->stop()->toArray();
                $this->flash->keep($result);
                return Response::json($result);
            default:
                return Flash::redirect(Flash::UNKNOWN);
        }
    }
}
