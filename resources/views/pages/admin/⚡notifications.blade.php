<?php

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Layout('layouts::admin')]
    #[Title('Notifikasi')]

    public string $filter = 'all';

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function notifications(): LengthAwarePaginator
    {
        $query = auth()->user()
            ->notifications()
            ->latest();

        if ($this->filter === 'unread') {
            $query->whereNull('read_at');
        }

        return $query->paginate(15);
    }

    public function markAsRead(string $notificationId): void
    {
        auth()->user()
            ->notifications()
            ->whereKey($notificationId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function markAllAsRead(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
    }
};
?>

<div>
    @php
        $notifications = $this->notifications();
        $unreadCount = auth()->user()->unreadNotifications()->count();
    @endphp

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-semibold text-content-primary">Notifikasi</h1>
            <p class="mt-1 text-sm text-content-secondary">Riwayat perubahan status server fisik.</p>
        </div>

        @if ($unreadCount > 0)
            <button
                type="button"
                wire:click="markAllAsRead"
                class="ina-button ina-button--secondary ina-button--sm"
            >
                <i class="ti ti-checks text-base" aria-hidden="true"></i>
                Tandai semua dibaca
            </button>
        @endif
    </div>

    <div class="mt-6 flex w-fit gap-1 rounded-lg border border-stroke-primary bg-background-primary p-1">
        <button
            type="button"
            wire:click="$set('filter', 'all')"
            class="rounded-md px-3 py-2 text-sm font-medium transition-colors {{ $filter === 'all' ? 'bg-guide-50 text-guide-700' : 'text-content-secondary hover:bg-background-tertiary hover:text-content-primary' }}"
            @if ($filter === 'all') aria-current="page" @endif
        >
            Semua
        </button>
        <button
            type="button"
            wire:click="$set('filter', 'unread')"
            class="rounded-md px-3 py-2 text-sm font-medium transition-colors {{ $filter === 'unread' ? 'bg-guide-50 text-guide-700' : 'text-content-secondary hover:bg-background-tertiary hover:text-content-primary' }}"
            @if ($filter === 'unread') aria-current="page" @endif
        >
            Belum dibaca
            @if ($unreadCount > 0)
                <span class="ml-1 rounded-full bg-negative-500 px-1.5 py-0.5 text-[10px] leading-4 text-white">{{ $unreadCount }}</span>
            @endif
        </button>
    </div>

    <div class="mt-4 overflow-hidden rounded-lg border border-stroke-primary bg-background-primary">
        @forelse ($notifications as $notification)
            @php
                $status = data_get($notification->data, 'status');
                $isOffline = $status === 'OFF';
            @endphp
            <article
                wire:key="notification-page-{{ $notification->id }}"
                class="flex gap-3 border-b border-stroke-primary px-4 py-4 last:border-b-0 sm:px-6 {{ $notification->read_at === null ? 'bg-guide-50/50' : '' }}"
            >
                <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $isOffline ? 'bg-negative-50 text-negative-600' : 'bg-positive-50 text-positive-600' }}">
                    <i class="ti {{ $isOffline ? 'ti-server-off' : 'ti-server' }} text-lg" aria-hidden="true"></i>
                </span>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-semibold text-content-primary">{{ data_get($notification->data, 'title', 'Notifikasi') }}</h2>
                            <p class="mt-1 text-sm text-content-secondary">{{ data_get($notification->data, 'message') }}</p>
                        </div>
                        @if ($notification->read_at === null)
                            <span class="rounded-full bg-guide-50 px-2 py-1 text-xs font-medium text-guide-700">Belum dibaca</span>
                        @else
                            <span class="rounded-full bg-background-tertiary px-2 py-1 text-xs font-medium text-content-tertiary">Sudah dibaca</span>
                        @endif
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-2 text-xs text-content-tertiary">
                        <time datetime="{{ $notification->created_at->toIso8601String() }}">
                            {{ $notification->created_at->diffForHumans() }}
                        </time>
                        @if (data_get($notification->data, 'server_count'))
                            <span aria-hidden="true">•</span>
                            <span>{{ data_get($notification->data, 'server_count') }} server terdampak</span>
                        @endif
                        <a
                            href="{{ route('admin.assets.servers.index') }}"
                            wire:navigate
                            class="font-medium text-guide-600 hover:text-guide-700"
                        >
                            Lihat daftar server
                        </a>
                    </div>

                    @if ($notification->read_at === null)
                        <button
                            type="button"
                            wire:click="markAsRead('{{ $notification->id }}')"
                            class="mt-3 text-xs font-medium text-guide-600 hover:text-guide-700"
                        >
                            Tandai sudah dibaca
                        </button>
                    @endif
                </div>
            </article>
        @empty
            <div class="px-6 py-16 text-center">
                <i class="ti ti-bell-off text-3xl text-content-tertiary" aria-hidden="true"></i>
                <h2 class="mt-3 text-sm font-semibold text-content-primary">Belum ada notifikasi</h2>
                <p class="mt-1 text-sm text-content-secondary">Perubahan status server akan muncul di halaman ini.</p>
            </div>
        @endforelse
    </div>

    @if ($notifications->hasPages())
        <div class="mt-6">{{ $notifications->links('vendor.pagination.tailwind') }}</div>
    @endif
</div>
