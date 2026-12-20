<?php

namespace App\Support\Monitoring;

final readonly class PingResult
{
    public function __construct(
        public bool $reachable,
        public ?int $responseTimeMs = null,
        public ?string $error = null,
    ) {}
}
