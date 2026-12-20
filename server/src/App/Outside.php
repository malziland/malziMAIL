<?php

declare(strict_types=1);

namespace Malzimail\App;

use Malzimail\Http\CurlHttpClient;
use Malzimail\Http\HttpClient;
use Malzimail\Mail\ImapConnector;
use Malzimail\Support\Clock;

/** Everything beyond this program: the web, the mail server and the time. */
final readonly class Outside
{
    public function __construct(
        public HttpClient $http = new CurlHttpClient(),
        public ImapConnector $imap = new ImapConnector(),
        public Clock $clock = new Clock(),
    ) {
    }
}
