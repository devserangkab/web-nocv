<?php

namespace App\Console\Commands;

use App\Enums\ServerStatus;
use App\Models\ServerStatusTransition;
use App\Models\User;
use App\Notifications\ServerStatusSummary;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

#[Signature('servers:notify-status')]
#[Description('Publish grouped physical server status notifications')]
final class PublishServerStatusNotifications extends Command
{
    public function handle(): int
    {
        $published = DB::transaction(function (): int {
            $transitions = ServerStatusTransition::query()
                ->whereNull('notified_at')
                ->with('server:id,server_name,static_ip')
                ->orderBy('occurred_at')
                ->lockForUpdate()
                ->get();

            if ($transitions->isEmpty()) {
                return 0;
            }

            $users = User::query()->get();
            $groups = $transitions->groupBy(fn (ServerStatusTransition $transition): string => $transition->status->value);

            foreach ($groups as $statusValue => $group) {
                $firstTransition = $group->first();
                $servers = $group
                    ->map(fn (ServerStatusTransition $transition): array => [
                        'id' => $transition->server->id,
                        'name' => $transition->server->server_name,
                        'ip' => $transition->server->static_ip,
                    ])
                    ->unique('id')
                    ->values()
                    ->all();

                Notification::send($users, new ServerStatusSummary(
                    status: ServerStatus::from($statusValue),
                    servers: $servers,
                    occurredAt: $firstTransition->occurred_at->format('Y-m-d H:i:s P'),
                ));
            }

            ServerStatusTransition::query()
                ->whereKey($transitions->modelKeys())
                ->update(['notified_at' => now()]);

            return $transitions->count();
        });

        if ($published > 0) {
            $this->info("Published {$published} server status transitions.");
        }

        return self::SUCCESS;
    }
}
