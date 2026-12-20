<?php

namespace App\Support\Monitoring;

use App\Contracts\ServerPinger;
use Symfony\Component\Process\Process;
use Throwable;

final class IcmpPinger implements ServerPinger
{
    public function __construct(private readonly int $timeoutMilliseconds = 2500) {}

    public function ping(string $ip): PingResult
    {
        $startedAt = hrtime(true);
        $timeoutSeconds = max(1, (int) ceil($this->timeoutMilliseconds / 1000));
        $command = PHP_OS_FAMILY === 'Windows'
            ? ['ping', '-n', '1', '-w', (string) $this->timeoutMilliseconds, $ip]
            : ['ping', '-c', '1', '-W', (string) $timeoutSeconds, $ip];

        try {
            $process = new Process($command);
            $process->setTimeout(($this->timeoutMilliseconds / 1000) + 1);
            $process->run();
        } catch (Throwable $exception) {
            return new PingResult(false, null, $exception->getMessage());
        }

        if ($process->isSuccessful()) {
            $elapsedMilliseconds = (int) max(1, round((hrtime(true) - $startedAt) / 1_000_000));
            $responseTime = $elapsedMilliseconds;

            if (preg_match('/time[=<]\s*([0-9]+(?:[.,][0-9]+)?)\s*ms/i', $process->getOutput(), $matches) === 1) {
                $responseTime = (int) max(1, round((float) str_replace(',', '.', $matches[1])));
            }

            return new PingResult(true, $responseTime);
        }

        $error = trim($process->getErrorOutput()) ?: trim($process->getOutput());

        return new PingResult(false, null, $error !== '' ? mb_substr($error, 0, 1000) : 'Host tidak merespons ping.');
    }
}
