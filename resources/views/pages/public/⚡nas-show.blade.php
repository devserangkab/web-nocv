<?php

use App\Enums\NasStatus;
use App\Models\Nas;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new class extends Component
{
    #[Layout('layouts::public')]
    #[Title('Info NAS')]

    public Nas $nas;

    public function mount(string $nasId): void
    {
        $this->nas = Nas::query()
            ->with(['rack.location', 'location'])
            ->where('nas_id', $nasId)
            ->firstOrFail();

        // Sudah login & berhak lihat detail -> arahkan ke halaman admin.
        $user = Auth::user();
        if ($user !== null && $user->can('nas.view')) {
            $this->redirectRoute('admin.assets.nas.show', ['nasId' => $this->nas->nas_id], navigate: true);

            return;
        }
    }
};
?>

<div class="mx-auto max-w-4xl w-full">
    <div class="mx-auto w-full">
        <h1 class="flex flex-wrap items-center gap-2 text-xl font-semibold text-content-primary">
            {{ $nas->name }}
            <span class="ina-badge ina-badge--soft ina-badge--neutral ina-badge--sm">{{ $nas->nas_id }}</span>
        </h1>
        <p class="mt-1 text-sm text-content-secondary">Informasi dasar perangkat NAS. Detail lengkap tersedia untuk pengguna terautentikasi.</p>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2 w-full mx-auto">
        <div class="ina-card relative ina-card--stack p-6 md:row-span-2">

            <div class="flex justify-between flex-col">

                <div class="flex flex-col">
                    <h2 class="text-base font-semibold text-content-primary">Informasi Umum</h2>
                    <p class="mt-0.5 text-sm text-content-secondary">Identitas dasar perangkat NAS.</p>
                </div>

                <svg class="w-[135px] mx-auto mt-12" viewBox="0 0 152 152" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M0.900024 104.233L86.0352 150.9V83.1222L0.900024 36.4556V104.233Z" fill="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M150.9 115.344L86.035 150.9V83.1223L150.9 47.5667V115.344Z" fill="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M65.7649 0.900024L150.9 47.5667L86.0352 83.1222L0.900024 36.4556L65.7649 0.900024Z" fill="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M5.96765 100.344L21.1704 108.678V55.3444L5.96765 47.0111V100.344Z" fill="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M13.0622 62.0112C14.355 62.0112 15.4029 61.0162 15.4029 59.7889C15.4029 58.5616 14.355 57.5667 13.0622 57.5667C11.7695 57.5667 10.7216 58.5616 10.7216 59.7889C10.7216 61.0162 11.7695 62.0112 13.0622 62.0112Z" fill="#84C0D8"/>
                    <path d="M10.0216 94.7889L17.1162 98.6778" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M25.2242 110.9L40.427 119.233V65.9L25.2242 57.5667V110.9Z" fill="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M32.3188 72.5667C33.6115 72.5667 34.6595 71.5718 34.6595 70.3445C34.6595 69.1172 33.6115 68.1223 32.3188 68.1223C31.0261 68.1223 29.9781 69.1172 29.9781 70.3445C29.9781 71.5718 31.0261 72.5667 32.3188 72.5667Z" fill="#84C0D8"/>
                    <path d="M29.2784 105.344L36.373 109.233" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M44.4812 121.456L59.6839 129.789V76.4556L44.4812 68.1223V121.456Z" fill="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M51.5758 83.1222C52.8685 83.1222 53.9165 82.1273 53.9165 80.9C53.9165 79.6727 52.8685 78.6778 51.5758 78.6778C50.2831 78.6778 49.2351 79.6727 49.2351 80.9C49.2351 82.1273 50.2831 83.1222 51.5758 83.1222Z" fill="#84C0D8"/>
                    <path d="M48.535 115.9L55.6296 119.789" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M63.7378 132.011L78.9405 140.344V87.0111L63.7378 78.6778V132.011Z" fill="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                    <path d="M70.8324 93.6778C72.1251 93.6778 73.1731 92.6829 73.1731 91.4556C73.1731 90.2283 72.1251 89.2333 70.8324 89.2333C69.5397 89.2333 68.4917 90.2283 68.4917 91.4556C68.4917 92.6829 69.5397 93.6778 70.8324 93.6778Z" fill="#84C0D8"/>
                    <path d="M67.7919 126.456L74.8865 130.344" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" stroke="#84C0D8"/>
                </svg>

            </div>

            <div class="md:pt-12 pt-5">
                <dl class="space-y-2 text-xs md:text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Kode</dt>
                        <dd class="font-medium text-content-primary text-right">{{ $nas->nas_id }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Nama</dt>
                        <dd class="font-medium text-content-primary text-right">{{ $nas->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Brand</dt>
                        <dd class="font-medium text-content-primary text-right">{{ $nas->brand ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">OS</dt>
                        <dd class="font-medium text-content-primary text-right">{{ $nas->os ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Status</dt>
                        <dd class="text-right">
                            @php $isOn = $nas->status === NasStatus::On; @endphp
                            <span class="ina-badge ina-badge--soft ina-badge--sm {{ $isOn ? 'ina-badge--success' : 'ina-badge--neutral' }}">
                                {{ $nas->status->value }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="ina-card ina-card--stack p-6">
            <h2 class="text-base font-semibold text-content-primary">Kapasitas</h2>
            <p class="mt-0.5 text-sm text-content-secondary">Penyimpanan perangkat.</p>

            <div class="pt-5">
                <dl class="space-y-2 text-xs md:text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Storage</dt>
                        <dd class="text-right font-medium text-content-primary">{{ $nas->storage_size !== null ? number_format($nas->storage_size / 1024).' GB' : '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Bays</dt>
                        <dd class="text-right font-medium text-content-primary">{{ $nas->bays !== null ? $nas->bays.' slot' : '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">RAID</dt>
                        <dd class="text-right font-medium text-content-primary">{{ $nas->raid_level ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Posisi</dt>
                        <dd class="text-right font-medium text-content-primary">{{ $nas->position !== null ? 'U'.$nas->position : ($nas->rack !== null ? '-' : 'Tanpa rack') }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="ina-card ina-card--stack p-6">
            <h2 class="text-base font-semibold text-content-primary">Lokasi Fisik</h2>
            <p class="mt-0.5 text-sm text-content-secondary">Penempatan perangkat.</p>

            <div class="pt-5">
                <dl class="space-y-2 text-xs md:text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Server Room</dt>
                        <dd class="text-right font-medium text-content-primary">{{ $nas->effective()?->name ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-content-tertiary min-w-[85px]">Rack</dt>
                        <dd class="text-right font-medium text-content-primary">
                            @if ($nas->rack !== null)
                                {{ $nas->rack->name }}
                                <span class="text-xs text-content-tertiary">({{ $nas->rack->rack_id }})</span>
                            @else
                                <span class="text-content-tertiary">Tanpa rack</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

</div>
