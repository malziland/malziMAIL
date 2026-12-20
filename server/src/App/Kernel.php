<?php

declare(strict_types=1);

namespace Malzimail\App;

use Malzimail\Admin\AdminController;
use Malzimail\Database\Database;
use Malzimail\Database\Migrator;
use Malzimail\Http\Request;
use Malzimail\Http\Response;
use Malzimail\Http\SecurityHeaders;
use Malzimail\Legal\LegalController;
use Malzimail\Participant\ApiController;
use Malzimail\Participant\EntryController;
use Malzimail\Setup\SetupController;
use Malzimail\Setup\SetupStore;
use Malzimail\Support\ErrorSummary;
use Malzimail\View\View;

/** Request in, response out. */
final class Kernel
{
    private ?Services $services = null;

    private bool $isDailyCall = false;

    private readonly View $view;

    public function __construct(
        private readonly string $root,
        private readonly string $storage,
        private readonly Outside $outside = new Outside(),
    ) {
        $this->view = new View($root . '/templates');
    }

    public function handle(Request $request): Response
    {
        try {
            $response = $this->route($request);
        } catch (\Throwable $error) {
            error_log('Request failed: ' . ErrorSummary::of($error));
            $response = str_starts_with($request->path(), '/api/')
                ? Response::json(['error' => 'internal'], 500)
                : Response::html($this->view->page('Störung', 'error'), 500);
        }

        return SecurityHeaders::apply($response);
    }

    /** Background work after the answer was sent. */
    public function finish(): void
    {
        try {
            if ($this->services !== null && $this->services->settings->get('setup_completed') === '1') {
                $cleanup = $this->services->cleanup();
                $mailSync = $this->services->mailSync();
                $this->isDailyCall ? $cleanup->runDaily($mailSync) : $cleanup->run($mailSync);
            }
        } catch (\Throwable $error) {
            error_log('Cleanup failed: ' . ErrorSummary::of($error));
        }
    }

    private function route(Request $request): Response
    {
        $store = new SetupStore($this->root, $this->storage, $this->outside);
        $config = Config::load($store->configFile());
        if (($config === null || $config->forceHttps) && !$request->isHttps() && !$request->isLocal()) {
            return $request->isPost()
                ? Response::text('HTTPS required', 403)
                : Response::redirect('https://' . $request->header('host') . $request->path(), 308);
        }
        if ($request->isPost() && !$request->isSameOrigin()) {
            return Response::text('Cross-origin request blocked', 403);
        }
        $this->services = $config === null ? null : $this->connect($config);
        $isReady = $this->services !== null && $this->services->settings->get('setup_completed') === '1';
        if (!$isReady || $request->path() === '/setup') {
            return $this->setup($request, $store, $isReady);
        }

        return $this->dispatch($request, $this->services);
    }

    /** After an update of the files the database follows here, before anything else uses it. */
    private function connect(Config $config): Services
    {
        $database = Database::connect(...array_values($config->database));
        (new Migrator($database, $this->root . '/migrations'))->update();

        return new Services($config, $database, $this->outside);
    }

    private function setup(Request $request, SetupStore $store, bool $isReady): Response
    {
        if ($isReady) {
            return Response::redirect('/admin');
        }
        if (str_starts_with($request->path(), '/api/') || $request->path() === '/cron') {
            return Response::json(['error' => 'not_set_up'], 503);
        }

        return (new SetupController($this->view, $store, $this->services))->handle($request);
    }

    private function dispatch(Request $request, Services $services): Response
    {
        $path = $request->path();
        $this->isDailyCall = $path === '/cron';
        if (str_starts_with($path, '/api/')) {
            return (new ApiController($services))->handle($request);
        }
        if ($path === '/admin' || str_starts_with($path, '/admin/')) {
            return (new AdminController($services, $this->view))->handle($request);
        }

        return match ($path) {
            '/', '/index.html' => (new EntryController($services, $this->view))->handle($request),
            '/cockpit' => Response::redirect('/admin', 308),
            '/cron' => Response::text('ok', 200),
            '/impressum', '/datenschutz', '/nutzungsbedingungen', '/agb'
                => (new LegalController($services, $this->view, $this->storage . '/legal'))->handle($request),
            default => Response::text('Not found', 404),
        };
    }
}
