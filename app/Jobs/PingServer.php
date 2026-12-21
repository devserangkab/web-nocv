<?php

namespace App\Jobs;

use App\Contracts\ServerPinger;
use App\Enums\ServerStatus;
use App\Models\Server;
use App\Models\ServerDowntimeEvent;
use App\Models\ServerStatusTransition;
use App\Support\Monitoring\PingResult;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

final class PingServer implements ShouldBeUnique, ShouldQueue
{
    private const int FAILURE_THRESHOLD = 2;

    use Queueable;

    public int $tries = 1;

    public int $timeout = 10;

    public int $uniqueFor = 55;

    public function __construct(public int $serverId) {}

    public function uniqueId(): string
    {
        return (string) $this->serverId;
    }

    public function handle(ServerPinger $pinger): void
    {
        $server = Server::find($this->serverId);

        if ($server === null || blank($server->static_ip)) {
            return;
        }

        $result = $pinger->ping($server->static_ip);

        DB::transaction(function () use ($result): void {
            $server = Server::query()->lockForUpdate()->find($this->serverId);

            if ($server === null || blank($server->static_ip)) {
                return;
            }

            $this->recordResult($server, $result);
        });
    }

    private function recordResult(Server $server, PingResult $result): void
    {
        $now = now();
        $attributes = [
            'last_ping_at' => $now,
            'last_ping_response_ms' => $result->responseTimeMs,
            'last_ping_error' => $result->error,
        ];

        if ($result->reachable) {
            $openEvent = ServerDowntimeEvent::query()
                ->where('server_id', $server->id)
                ->whereNull('ended_at')
                ->latest('started_at')
                ->first();

            if ($openEvent !== null) {
                $openEvent->update([
                    'ended_at' => $now,
                    'duration_seconds' => $openEvent->started_at->diffInSeconds($now),
                ]);
            }

            if ($server->last_ping_at !== null && $server->status === ServerStatus::Off) {
                $this->recordTransition($server, ServerStatus::On, $now);
            }

            $attributes += [
                'status' => ServerStatus::On,
                'ping_failure_count' => 0,
                'ping_failure_started_at' => null,
            ];
        } else {
            $failureStartedAt = $server->ping_failure_started_at ?? $now;
            $failureCount = min($server->ping_failure_count + 1, 255);

            $attributes += [
                'ping_failure_count' => $failureCount,
                'ping_failure_started_at' => $failureStartedAt,
            ];

            if ($failureCount >= self::FAILURE_THRESHOLD) {
                $openEvent = ServerDowntimeEvent::query()
                    ->where('server_id', $server->id)
                    ->whereNull('ended_at')
                    ->latest('started_at')
                    ->first();

                if ($openEvent === null) {
                    ServerDowntimeEvent::create([
                        'server_id' => $server->id,
                        'started_at' => $failureStartedAt,
                        'reason' => $result->error,
                    ]);
                }

                if ($server->status === ServerStatus::On) {
                    $this->recordTransition($server, ServerStatus::Off, $now);
                }

                $attributes['status'] = ServerStatus::Off;
            }
        }

        $server->forceFill($attributes)->save();
    }

    private function recordTransition(Server $server, ServerStatus $status, CarbonInterface $occurredAt): void
    {
        ServerStatusTransition::create([
            'server_id' => $server->id,
            'status' => $status,
            'occurred_at' => $occurredAt,
        ]);
    }
}
