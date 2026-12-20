<?php

/** One login with a wrong password, for the test with simultaneous attempts. Arguments: storage folder, start time. */

declare(strict_types=1);

use Malzimail\App\Kernel;
use Malzimail\Http\Request;

require dirname(__DIR__) . '/vendor/autoload.php';

[, $storage, $start] = (array) $_SERVER['argv'] + ['', '', ''];
time_sleep_until(is_numeric($start) ? (float) $start : 0);
$request = new Request([], ['password' => 'falsch'], [], [
    'REQUEST_METHOD' => 'POST',
    'REQUEST_URI' => '/admin',
    'HTTPS' => 'on',
    'REMOTE_ADDR' => '192.0.2.7',
]);
echo (new Kernel(dirname(__DIR__), is_string($storage) ? $storage : ''))->handle($request)->status;
