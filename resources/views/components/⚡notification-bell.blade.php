<?php

use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    #[Computed]
    public function notifications(): Collection
    {
        return auth()->user()
            ->notifications()
            ->latest()
            ->limit(8)
            ->get();
    }

    #[Computed]
    public function unreadCount(): int
    {
        return auth()->user()->unreadNotifications()->count();
    }

    public function markAsRead(string $notificationId): void
    {
        auth()->user()
            ->notifications()
            ->whereKey($notificationId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        unset($this->notifications, $this->unreadCount);
    }

    public function markAllAsRead(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);

        unset($this->notifications, $this->unreadCount);
    }
};
?>

<div
    class="relative"
    wire:poll.30s
    x-data="{ open: false }"
    @click.outside="open = false"
>
    <button
        type="button"
        class="relative flex h-8 w-8 items-center justify-center rounded-md text-content-tertiary transition-colors duration-150 hover:bg-background-tertiary hover:text-content-primary"
        aria-label="Notifikasi"
        :aria-expanded="open.toString()"
        @click="open = !open"
    >
        <i class="ti ti-bell text-lg" aria-hidden="true"></i>
        @if ($this->unreadCount > 0)
            <span class="absolute -right-1 -top-1 flex min-h-4 min-w-4 items-center justify-center rounded-full bg-negative-500 px-1 text-[10px] font-semibold leading-4 text-white">
                {{ $this->unreadCount > 99 ? '99+' : $this->unreadCount }}
            </span>
        @endif
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition:enter="transition duration-150 ease-out"
        x-transition:enter-start="opacity-0 translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition duration-100 ease-in"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-1"
        class="absolute right-0 top-10 z-50 w-80 overflow-hidden rounded-lg border border-stroke-primary bg-background-primary shadow-lg sm:w-96"
    >
        <div class="flex items-center justify-between border-b border-stroke-primary px-4 py-3">
            <h2 class="text-sm font-semibold text-content-primary">Notifikasi</h2>
            @if ($this->unreadCount > 0)
                <button
                    type="button"
                    wire:click="markAllAsRead"
                    class="text-xs font-medium text-guide-600 hover:text-guide-700"
                >
                    Tandai semua dibaca
                </button>
            @endif
        </div>

        <div class="max-h-96 overflow-y-auto">
            @forelse ($this->notifications as $notification)
                @php
                    $status = data_get($notification->data, 'status');
                    $isOffline = $status === 'OFF';
                @endphp
                <a
                    wire:key="notification-{{ $notification->id }}"
                    href="{{ route('admin.notifications.index') }}"
                    wire:click="markAsRead('{{ $notification->id }}')"
                    wire:navigate
                    @click="open = false"
                    class="flex gap-3 border-b border-stroke-primary px-4 py-3 transition-colors duration-150 hover:bg-background-tertiary {{ $notification->read_at === null ? 'bg-guide-50/50' : '' }}"
                >
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $isOffline ? 'bg-negative-50 text-negative-600' : 'bg-positive-50 text-positive-600' }}">
                        <i class="ti {{ $isOffline ? 'ti-server-off' : 'ti-server' }} text-base" aria-hidden="true"></i>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-start justify-between gap-2">
                            <span class="text-sm font-medium text-content-primary">{{ data_get($notification->data, 'title') }}</span>
                            @if ($notification->read_at === null)
                                <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-guide-500" aria-label="Belum dibaca"></span>
                            @endif
                        </span>
                        <span class="mt-0.5 block text-xs leading-5 text-content-secondary">{{ data_get($notification->data, 'message') }}</span>
                        <time class="mt-1 block text-[11px] text-content-tertiary">{{ $notification->created_at->diffForHumans() }}</time>
                    </span>
                </a>
            @empty
                <div class="px-4 py-8 text-center">
                    <i class="ti ti-bell-off text-2xl text-content-tertiary" aria-hidden="true"></i>
                    <p class="mt-2 text-sm text-content-secondary">Belum ada notifikasi.</p>
                </div>
            @endforelse
        </div>

        <div class="border-t border-stroke-primary px-4 py-3 text-center">
            <a
                href="{{ route('admin.notifications.index') }}"
                wire:navigate
                @click="open = false"
                class="text-xs font-medium text-guide-600 hover:text-guide-700"
            >
                Lihat semua notifikasi
            </a>
        </div>
    </div>
</div>
