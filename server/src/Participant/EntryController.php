<?php

declare(strict_types=1);

namespace Malzimail\Participant;

use Malzimail\App\Services;
use Malzimail\Http\Request;
use Malzimail\Http\Response;
use Malzimail\View\View;

/** "/" shows the participant page with a valid workshop link, else the start page. */
final readonly class EntryController
{
    public const string COOKIE = 'mzm_t';

    public function __construct(private Services $services, private View $view)
    {
    }

    public function handle(Request $request): Response
    {
        $linkToken = strtolower($request->query('t'));
        $token = $linkToken !== '' ? $linkToken : strtolower($request->cookie(self::COOKIE));
        $workshop = $token === '' ? null : $this->services->workshops->find($token);
        if ($workshop === null || !$workshop->isRunning($this->services->clock->nowMs())) {
            $domain = htmlspecialchars($this->services->mailbox->domain());

            return Response::html(str_replace('{{mail-domain}}', $domain, $this->view->staticPage('landing')));
        }

        return Response::html($this->view->staticPage('app'))
            ->withCookie(self::COOKIE, $token, self::cookieSeconds($this->services));
    }

    /** As long as an address is valid, so that the inbox can be opened again until the end. */
    public static function cookieSeconds(Services $services): int
    {
        return $services->settings->ttlHours() * 3600;
    }
}
