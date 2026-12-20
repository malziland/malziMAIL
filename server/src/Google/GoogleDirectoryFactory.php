<?php

declare(strict_types=1);

namespace Malzimail\Google;

use Malzimail\Http\HttpClient;
use Malzimail\Support\Clock;

final readonly class GoogleDirectoryFactory
{
    public function __construct(private HttpClient $http, private Clock $clock)
    {
    }

    public function create(GoogleConfig $config): GoogleDirectory
    {
        return new GoogleDirectory($config, new GoogleApi($config, $this->http, $this->clock));
    }
}
