<?php

namespace App\Contracts;

use App\Support\Monitoring\PingResult;

interface ServerPinger
{
    public function ping(string $ip): PingResult;
}
