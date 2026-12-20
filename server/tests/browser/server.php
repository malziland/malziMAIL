<?php

/**
 * Router for "php -S": the real application with a fake Google and a fake mail
 * server. Mails are .eml files in $MALZIMAIL_STORAGE/mails, named <uid>.eml.
 * More files there control the test: "fault" (pattern of paths that fail), "lost" (they work,
 * but the answer gets lost), "google-down"
 * and "control.html" (shown as it is, with the policy in "control.csp"). "requests.txt"
 * collects every requested URL, like the access log of a web server.
 */

declare(strict_types=1);

use Malzimail\App\Kernel;
use Malzimail\App\Outside;
use Malzimail\Http\HttpResult;
use Malzimail\Http\Request;
use Malzimail\Mail\ImapConnection;
use Malzimail\Mail\ImapConnector;
use Malzimail\Tests\FakeHttp;
use Malzimail\Tests\FakeImap;

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';

$request = Request::fromGlobals();
$storage = (string) getenv('MALZIMAIL_STORAGE');
$url = is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '';
file_put_contents("$storage/requests.txt", $request->method() . " $url\n", FILE_APPEND | LOCK_EX);
$fault = (string) @file_get_contents($storage . '/fault');
if ($fault !== '' && preg_match("#$fault#", $request->method() . ' ' . $request->path()) === 1) {
    http_response_code(500);
    return true;
}
if ($request->path() === '/control') {
    header('content-security-policy: ' . file_get_contents($storage . '/control.csp'));
    readfile($storage . '/control.html');
    return true;
}
if ($request->path() !== '/' && is_file($root . '/public' . $request->path())) {
    return false;
}

$mails = [];
foreach ((array) glob($storage . '/mails/*.eml') as $file) {
    $mails[(int) basename((string) $file, '.eml')] = (string) file_get_contents((string) $file);
}
$server = new FakeImap($mails);
$connector = new class ($server) extends ImapConnector {
    public function __construct(private readonly FakeImap $server)
    {
    }

    public function connect(string $host): ImapConnection
    {
        $this->server->reconnect();
        return $this->server;
    }
};
$http = new FakeHttp(is_file($storage . '/google-down') ? ['POST' => [new HttpResult(500, '{}')]] : []);
$kernel = new Kernel($root, $storage, new Outside($http, $connector));
$response = $kernel->handle($request);
$lost = (string) @file_get_contents($storage . '/lost');
if ($lost !== '' && preg_match("#$lost#", $request->method() . ' ' . $request->path()) === 1) {
    http_response_code(502);
} else {
    $response->send();
}
$kernel->finish();
foreach (array_keys(array_diff_key($mails, $server->mails)) as $uid) {
    @unlink("$storage/mails/$uid.eml");
}
