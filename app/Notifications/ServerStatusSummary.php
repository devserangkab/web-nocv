<?php

namespace App\Notifications;

use App\Enums\ServerStatus;
use Illuminate\Notifications\Notification;

final class ServerStatusSummary extends Notification
{
    /**
     * @param  array<int, array{id: int, name: string, ip: ?string}>  $servers
     */
    public function __construct(
        public readonly ServerStatus $status,
        public readonly array $servers,
        public readonly string $occurredAt,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'server-status-summary';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $serverCount = count($this->servers);
        $statusLabel = $this->status === ServerStatus::Off ? 'OFF' : 'ON';
        $serverNames = array_column($this->servers, 'name');
        $visibleNames = array_slice($serverNames, 0, 3);
        $remainingCount = max(0, $serverCount - count($visibleNames));
        $serverLabel = implode(', ', $visibleNames);

        if ($remainingCount > 0) {
            $serverLabel .= " dan {$remainingCount} lainnya";
        }

        return [
            'category' => 'server-monitoring',
            'status' => $statusLabel,
            'title' => $this->status === ServerStatus::Off ? 'Server OFF' : 'Server kembali ON',
            'message' => "{$serverCount} server {$statusLabel}: {$serverLabel}",
            'server_count' => $serverCount,
            'servers' => $this->servers,
            'occurred_at' => $this->occurredAt,
        ];
    }
}
