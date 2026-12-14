{{-- Panel tab Gallery pada halaman detail entitas (grid thumbnail media polymorphic) --}}
@props([
    'medias',
    'name' => 'entitas',
    'addHref' => null,
])

<div class="ina-card ina-card--stack p-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-base font-semibold text-content-primary">Gallery</h2>
            <p class="mt-0.5 text-sm text-content-secondary">Foto dan bukti visual terkait {{ $name }}.</p>
        </div>
        @if ($addHref && auth()->user()?->can('media.create'))
            <a href="{{ $addHref }}" wire:navigate class="ina-button ina-button--primary ina-button--sm">
                <i class="ti ti-photo-up text-base" aria-hidden="true"></i>
                Tambah
            </a>
        @endif
    </div>

    @if ($medias->isNotEmpty())
        <x-asset.media-viewer :medias="$medias">
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
                @foreach ($medias as $media)
                    <figure class="overflow-hidden rounded-lg border border-stroke-primary bg-background-secondary" wire:key="media-{{ $media->id }}">
                        <button
                            type="button"
                            class="group relative block h-36 w-full overflow-hidden bg-black media-dark-surface"
                            @click="open({{ $loop->index }})"
                            aria-label="Preview {{ $media->title ?? $media->media_id }}"
                        >
                            @if ($media->isVideo())
                                <video
                                    src="{{ route('admin.media.show', $media->media_id) }}#t=0.1"
                                    preload="metadata"
                                    muted
                                    playsinline
                                    tabindex="-1"
                                    class="pointer-events-none h-36 w-full object-cover"
                                ></video>
                                <span class="absolute inset-0 flex items-center justify-center">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-black/55 text-white shadow-sm">
                                        <i class="ti ti-player-play text-lg" aria-hidden="true"></i>
                                    </span>
                                </span>
                            @else
                                <img
                                    src="{{ route('admin.media.show', ['mediaId' => $media->media_id, 't' => 1]) }}"
                                    alt="{{ $media->title ?? 'Media' }}"
                                    loading="lazy"
                                    class="h-36 w-full object-cover transition-transform duration-200 group-hover:scale-105"
                                >
                            @endif

                            @if ($media->is_pano)
                                <span class="absolute left-1.5 top-1.5 inline-flex items-center gap-1 rounded-md bg-black/60 px-1.5 py-0.5 text-[10px] font-semibold text-white">
                                    <i class="ti ti-view-360 text-xs" aria-hidden="true"></i>
                                    360°
                                </span>
                            @endif
                        </button>
                        @if ($media->title !== null || $media->description !== null)
                            <figcaption class="px-3 py-2">
                                @if ($media->title !== null)
                                    <p class="truncate text-xs font-medium text-content-primary" title="{{ $media->title }}">{{ $media->title }}</p>
                                @endif
                                @if ($media->description !== null)
                                    <p class="mt-0.5 line-clamp-2 text-xs text-content-secondary" title="{{ $media->description }}">{{ $media->description }}</p>
                                @endif
                            </figcaption>
                        @endif
                    </figure>
                @endforeach
            </div>
        </x-asset.media-viewer>
    @else
        {{-- Empty state --}}
        <div class="flex flex-col items-center px-6 py-10 text-center">
            <x-asset.illustration name="nodata" size="sm" />
            <p class="mt-4 text-sm font-medium text-content-primary">Belum ada media terkait</p>
            <p class="mt-2 max-w-sm text-sm text-content-secondary">Media terkait {{ $name }} akan tampil di sini. Tambahkan lewat tombol di atas atau melalui menu Gallery.</p>
        </div>
    @endif
</div>
