<?php

use App\Models\Server;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new class extends Component
{
    #[Layout('layouts::public')]
    #[Title('Info Server')]

    public Server $server;

    public function mount(string $serverId): void
    {
        $this->server = Server::query()
            ->with(['rack.location', 'location'])
            ->where('server_id', $serverId)
            ->firstOrFail();

        // Sudah login & berhak lihat detail -> arahkan ke halaman admin.
        $user = Auth::user();
        if ($user !== null && $user->can('servers.view')) {
            $this->redirectRoute('admin.assets.servers.show', ['serverId' => $this->server->server_id], navigate: true);

            return;
        }
    }
};
?>

<div class="mx-auto max-w-4xl w-full">
    <div class="mx-auto w-full">
        <h1 class="flex flex-wrap items-center gap-2 text-xl font-semibold text-content-primary">
            {{ $server->server_name }}
            <span class="ina-badge ina-badge--soft ina-badge--neutral ina-badge--sm">{{ $server->server_id }}</span>
        </h1>
        <p class="mt-1 text-sm text-content-secondary">Informasi dasar server fisik. Detail lengkap tersedia untuk pengguna terautentikasi.</p>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2 w-full mx-auto">
        <div class="ina-card relative ina-card--stack p-6 md:row-span-2">

            <div class="flex justify-between flex-col">

                <div class="flex flex-col">
                    <h2 class="text-base font-semibold text-content-primary">Informasi Umum</h2>
                    <p class="mt-0.5 text-sm text-content-secondary">Identitas dasar server.</p>
                </div>

                <svg class="w-[135px] mx-auto mt-12" viewBox="0 0 152 122" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M0.900024 67.4547L87.313 120.9V93.6732L0.900024 40.2278V67.4547Z" fill="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M150.9 81.5723L87.3131 120.9V93.6732L150.9 54.3455V81.5723Z" fill="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M64.4869 0.900024L150.9 54.3454L87.313 93.6731L0.900024 40.2278L64.4869 0.900024Z" fill="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M4.9762 66.9504L20.4653 76.5302V55.3538L4.9762 45.7739V66.9504Z" fill="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M23.7262 78.5471L39.2153 88.1269V66.9504L23.7262 57.3706V78.5471Z" fill="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M77.5307 102.345C78.1026 102.345 78.5662 101.849 78.5662 101.236C78.5662 100.624 78.1026 100.127 77.5307 100.127C76.9588 100.127 76.4952 100.624 76.4952 101.236C76.4952 101.849 76.9588 102.345 77.5307 102.345Z" fill="#84C0D8"/>
                    <path d="M79.976 103.858C80.5479 103.858 81.0115 103.361 81.0115 102.749C81.0115 102.136 80.5479 101.64 79.976 101.64C79.4042 101.64 78.9406 102.136 78.9406 102.749C78.9406 103.361 79.4042 103.858 79.976 103.858Z" fill="#84C0D8"/>
                    <path d="M82.4218 105.371C82.9937 105.371 83.4573 104.874 83.4573 104.261C83.4573 103.649 82.9937 103.152 82.4218 103.152C81.85 103.152 81.3864 103.649 81.3864 104.261C81.3864 104.874 81.85 105.371 82.4218 105.371Z" fill="#84C0D8"/>
                </svg>

            </div>

            <div class="md:pt-12 pt-5">
                <dl class="space-y-2 text-xs md:text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Kode</dt>
                        <dd class="font-medium text-content-primary text-right">{{ $server->server_id }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Nama</dt>
                        <dd class="font-medium text-content-primary text-right">{{ $server->server_name }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Brand</dt>
                        <dd class="font-medium text-content-primary text-right">{{ $server->brand ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">OS</dt>
                        <dd class="font-medium text-content-primary text-right">{{ $server->os ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Status</dt>
                        <dd class="text-right">
                            @php $isOn = $server->status === \App\Enums\ServerStatus::On; @endphp
                            <span class="ina-badge ina-badge--soft ina-badge--sm {{ $isOn ? 'ina-badge--success' : 'ina-badge--neutral' }}">
                                {{ $server->status->value }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="ina-card ina-card--stack p-6">
            <h2 class="text-base font-semibold text-content-primary">Spesifikasi</h2>
            <p class="mt-0.5 text-sm text-content-secondary">Komponen fisik server.</p>

            <div class="pt-5">
                <dl class="space-y-2 text-xs md:text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">CPU</dt>
                        <dd class="text-right font-medium text-content-primary">{{ $server->cpu ?? '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="shrink-0 text-content-tertiary">Storage</dt>
                        <dd class="text-right font-medium text-content-primary">
                            @if ($server->storage !== null)
                                {{ $server->storage }}
                                @if ($server->storage_size !== null)
                                    <span class="text-xs text-content-tertiary">({{ number_format($server->storage_size / 1024) }} GB)</span>
                                @endif
                            @else
                                -
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="shrink-0 text-content-tertiary min-w-[85px]">Memory</dt>
                        <dd class="text-right font-medium text-content-primary">
                            @if ($server->memory !== null)
                                {{ $server->memory }}
                                @if ($server->memory_size !== null)
                                    <span class="text-xs text-content-tertiary">({{ number_format($server->memory_size / 1024) }} GB)</span>
                                @endif
                            @else
                                -
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="ina-card ina-card--stack p-6">
            <h2 class="text-base font-semibold text-content-primary">Lokasi Fisik</h2>
            <p class="mt-0.5 text-sm text-content-secondary">Penempatan server.</p>

            <div class="pt-5">
                <dl class="space-y-2 text-xs md:text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Server Room</dt>
                        <dd class="text-right font-medium text-content-primary">{{ $server->effective()?->name ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Rack</dt>
                        <dd class="text-right font-medium text-content-primary">
                            @if ($server->rack !== null)
                                {{ $server->rack->name }}
                                <span class="text-xs text-content-tertiary">({{ $server->rack->rack_id }})</span>
                            @else
                                <span class="text-content-tertiary">Tanpa rack</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Posisi</dt>
                        <dd class="text-right font-medium text-content-primary">{{ $server->position !== null ? 'U'.$server->position : '-' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

</div>
