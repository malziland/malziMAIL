<?php

declare(strict_types=1);

namespace Malzimail\Admin;

use Malzimail\App\Services;
use Malzimail\Http\Request;
use Malzimail\Http\Response;
use Malzimail\Mail\MailProblem;
use Malzimail\View\View;

final readonly class Dashboard
{
    public function __construct(private Services $services, private View $view)
    {
    }

    public function show(Request $request, string $flash): Response
    {
        $workshop = $this->services->workshop()->current();
        $isRunning = $workshop !== null && $workshop->isRunning($this->services->clock->nowMs());
        $link = $isRunning ? $request->origin() . '/?t=' . rawurlencode($workshop->token()) : '';

        return Response::html($this->view->page('Admin – malziMAIL', 'admin/dashboard', [
            'flash' => $flash,
            'link' => $link,
            'stats' => $this->services->google->stats(),
            'check' => new SystemCheck($this->services)->lines(),
            'isMailboxDown' => in_array(
                $this->services->status()->mailProblem(),
                [MailProblem::Server, MailProblem::Login, MailProblem::Password],
                true,
            ),
        ]));
    }

    /** @return array<string, mixed> polled by admin.js */
    public function liveStatus(): array
    {
        return [...$this->services->google->stats(), 'sc' => new SystemCheck($this->services)->lines()];
    }
}
