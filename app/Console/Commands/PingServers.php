<?php

namespace App\Console\Commands;

use App\Jobs\PingServer;
use App\Models\Server;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('servers:ping')]
#[Description('Queue ping checks for physical servers with a static IP')]
final class PingServers extends Command
{
    public function handle(): int
    {
        $dispatched = 0;

        Server::query()
            ->whereNotNull('static_ip')
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($servers) use (&$dispatched): void {
                foreach ($servers as $server) {
                    PingServer::dispatch((int) $server->id);
                    $dispatched++;
                }
            });

        $this->info("Queued {$dispatched} server ping checks.");

        return self::SUCCESS;
    }
}
