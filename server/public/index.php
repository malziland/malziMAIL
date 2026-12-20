<?php

// Plain syntax up to the version check, so that old PHP versions can show the hint.
if (PHP_VERSION_ID < 80500) {
    http_response_code(503);
    header('content-type: text/plain; charset=utf-8');
    echo 'malziMAIL braucht PHP 8.5 oder neuer. Auf diesem Webspace läuft PHP ' . PHP_VERSION . ".\n"
        . 'Stelle die PHP-Version bei deinem Hoster um und lade diese Seite neu.';
    exit;
}

umask(0077); // whatever this program writes is readable for nobody else on the server
$root = dirname(__DIR__);
$storage = $root . '/storage';
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('zend.exception_ignore_args', '1'); // the log must not quote addresses or passwords
if (is_dir($storage) && is_writable($storage)) {
    $log = $storage . '/error.log';
    if (is_file($log) && filesize($log) > 1048576) {
        rename($log, $log . '.old');
    }
    if (is_file($log)) {
        @chmod($log, 0600); // created before the umask above existed
    }
    ini_set('error_log', $log);
}

require $root . '/vendor/autoload.php';

ignore_user_abort(true);
$kernel = new Malzimail\App\Kernel($root, $storage);
$kernel->handle(Malzimail\Http\Request::fromGlobals())->send();
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
} else {
    flush();
}
$kernel->finish();
