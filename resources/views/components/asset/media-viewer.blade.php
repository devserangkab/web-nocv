{{--
    Lightbox media reusable: zoom/pan gambar datar, video, dan mode 360
    (foto/video equirectangular) dengan kontrol POV.
    Grid pemanggil cukup membungkus konten dengan komponen ini lalu memanggil
    open(index) dari tombol thumbnail.
--}}
@props([
    'medias',
])

@php
    $source = $medias instanceof \Illuminate\Contracts\Pagination\Paginator
        ? $medias->getCollection()
        : collect($medias);

    $items = $source
        ->map(function ($media) {
            $media->loadMissing(['mediable', 'addedBy']);

            return [
                'id' => $media->id,
                'type' => $media->type?->value ?? 'IMAGE',
                'url' => route('admin.media.show', $media->media_id),
                'title' => $media->title ?? $media->media_id,
                'description' => $media->description,
                'isPano' => (bool) $media->is_pano,
                'owner' => $media->mediable !== null
                    ? class_basename($media->mediable_type).' — '.($media->mediable->name ?? '-')
                    : null,
                'uploader' => $media->addedBy?->name ?? 'Sistem',
                'date' => $media->created_at?->format('d M Y H:i'),
            ];
        })
        ->values();
@endphp

<div
    class="contents"
    x-data="mediaViewer()"
    data-items="{{ json_encode($items, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
>
    {{ $slot }}

    <template x-teleport="body">
        <div class="contents media-dark-surface" @keydown.window="onKeydown($event)" x-on:livewire:navigating.window="destroy()">
            {{-- Backdrop --}}
            <div
                class="fixed inset-0 z-[60] bg-black/90 backdrop-blur-sm"
                x-show="isOpen"
                x-transition.opacity
                x-cloak
                @click="close()"
                aria-hidden="true"
            ></div>

            {{-- Panel --}}
            <div
                class="fixed inset-2 z-[61] flex flex-col overflow-hidden rounded-xl border border-white/10 bg-neutral-950 text-white shadow-2xl sm:inset-4 lg:inset-6"
                x-show="isOpen"
                x-transition.opacity.duration.150ms
                x-cloak
                role="dialog"
                aria-modal="true"
                :aria-label="item?.title || 'Preview media'"
                @click.stop
            >
                {{-- Header --}}
                <header class="flex items-start justify-between gap-3 border-b border-white/10 px-4 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-white" x-text="item?.title || 'Preview media'"></p>
                        <p class="mt-0.5 line-clamp-2 text-xs text-white/80" x-show="item?.description" x-text="item?.description"></p>
                    </div>

                    <div class="flex shrink-0 items-center gap-0.5">
                        <button
                            type="button"
                            class="flex h-8 items-center gap-1.5 rounded-lg px-2 text-xs font-medium text-white/85 transition-colors hover:bg-white/10 hover:text-white"
                            x-show="panoAvailable"
                            x-cloak
                            @click="toggleMode()"
                            :title="mode === 'pano' ? 'Tampilkan versi datar' : 'Tampilkan mode 360°'"
                        >
                            <i class="ti ti-view-360 text-base" aria-hidden="true"></i>
                            <span x-text="mode === 'pano' ? 'Datar' : '360°'"></span>
                        </button>

                        <div class="flex items-center gap-0.5" x-show="mode === 'pano' || item?.type === 'IMAGE'" x-cloak>
                            <span class="mx-1 h-5 w-px bg-white/10" aria-hidden="true"></span>

                            <button
                                type="button"
                                class="flex h-8 w-8 items-center justify-center rounded-lg text-white/85 transition-colors hover:bg-white/10 hover:text-white"
                                @click="zoomOut()"
                                title="Perkecil"
                                aria-label="Perkecil"
                            >
                                <i class="ti ti-minus text-base" aria-hidden="true"></i>
                            </button>

                            <button
                                type="button"
                                class="h-8 min-w-[3.25rem] rounded-lg px-1 text-xs font-medium tabular-nums text-white/85 transition-colors hover:bg-white/10 hover:text-white"
                                @click="resetZoom()"
                                :title="mode === 'pano' ? 'Reset arah pandang' : 'Reset zoom'"
                                aria-label="Reset zoom"
                                x-text="zoomLabel"
                            ></button>

                            <button
                                type="button"
                                class="flex h-8 w-8 items-center justify-center rounded-lg text-white/85 transition-colors hover:bg-white/10 hover:text-white"
                                @click="zoomIn()"
                                title="Perbesar"
                                aria-label="Perbesar"
                            >
                                <i class="ti ti-plus text-base" aria-hidden="true"></i>
                            </button>

                            <button
                                type="button"
                                class="flex h-8 w-8 items-center justify-center rounded-lg text-white/85 transition-colors hover:bg-white/10 hover:text-white"
                                @click="resetZoom()"
                                title="Reset tampilan"
                                aria-label="Reset tampilan"
                            >
                                <i class="ti ti-restore text-base" aria-hidden="true"></i>
                            </button>
                        </div>

                        <a
                            :href="item?.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-white/85 transition-colors hover:bg-white/10 hover:text-white"
                            title="Buka file asli"
                            aria-label="Buka file asli"
                        >
                            <i class="ti ti-external-link text-base" aria-hidden="true"></i>
                        </a>

                        <button
                            type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-white/85 transition-colors hover:bg-white/10 hover:text-white"
                            @click="close()"
                            title="Tutup (Esc)"
                            aria-label="Tutup"
                        >
                            <i class="ti ti-x text-lg" aria-hidden="true"></i>
                        </button>
                    </div>
                </header>

                {{-- Stage --}}
                <div
                    x-ref="stage"
                    class="relative min-h-0 flex-1 select-none overflow-hidden bg-black"
                    :class="mode === 'flat' && item?.type === 'IMAGE' ? 'touch-none' : ''"
                    @wheel="onWheel($event)"
                    @pointerdown="onPointerDown($event)"
                    @pointermove="onPointerMove($event)"
                    @pointerup="onPointerUp($event)"
                    @pointercancel="onPointerUp($event)"
                    @dblclick="toggleZoom($event)"
                >
                    {{-- Gambar datar (zoom/pan) --}}
                    <template x-if="item && item.type === 'IMAGE' && mode === 'flat'">
                        <img
                            x-ref="flatImage"
                            :src="item.url"
                            :alt="item.title"
                            draggable="false"
                            class="absolute left-1/2 top-1/2 max-h-full max-w-full select-none object-contain will-change-transform"
                            :style="`transform: translate(-50%, -50%) translate(${x}px, ${y}px) scale(${scale})`"
                            @load="onFlatImageLoad($event)"
                        >
                    </template>

                    {{-- Video datar --}}
                    <template x-if="item && item.type === 'VIDEO' && mode === 'flat'">
                        <video
                            x-ref="flatVideo"
                            :src="item.url"
                            controls
                            playsinline
                            preload="metadata"
                            class="h-full w-full object-contain"
                            @loadedmetadata="onFlatVideoMetadata($event)"
                        ></video>
                    </template>

                    {{-- Kontainer Photo Sphere Viewer --}}
                    <div x-ref="panoStage" x-show="mode === 'pano'" class="absolute inset-0" x-cloak></div>

                    {{-- Loader --}}
                    <div
                        class="pointer-events-none absolute inset-0 z-10 flex flex-col items-center justify-center gap-3 bg-black/60 text-white/90"
                        x-show="loading"
                        x-cloak
                    >
                        <i class="ti ti-loader-2 animate-spin text-3xl" aria-hidden="true"></i>
                        <p class="text-sm">Memuat panorama...</p>
                    </div>

                    {{-- Gagal muat 360 --}}
                    <div
                        class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-3 bg-black px-6 text-center text-white/90"
                        x-show="panoError"
                        x-cloak
                    >
                        <i class="ti ti-alert-triangle text-3xl text-amber-400" aria-hidden="true"></i>
                        <p class="max-w-sm text-sm">Viewer 360 tidak dapat dimuat. Browser mungkin tidak mendukung WebGL.</p>
                        <button
                            type="button"
                            class="rounded-lg bg-white/10 px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-white/20"
                            @click="forceFlat()"
                        >
                            Lihat versi datar
                        </button>
                    </div>

                    {{-- Petunjuk interaksi --}}
                    <p
                        class="pointer-events-none absolute bottom-3 left-3 z-10 rounded-md bg-black/50 px-2 py-1 text-xs text-white/80"
                        x-show="item && ! loading && ! panoError"
                        x-cloak
                    >
                        <span x-show="mode === 'pano'">Drag untuk memutar · Scroll/pinch untuk zoom</span>
                        <span x-show="mode === 'flat' && item?.type === 'IMAGE'">Scroll untuk zoom · Drag untuk geser · Dobel klik</span>
                        <span x-show="mode === 'flat' && item?.type === 'VIDEO'">Gunakan kontrol pemutar video</span>
                    </p>
                </div>

                {{-- Footer metadata --}}
                <footer class="flex flex-wrap items-center gap-x-2 gap-y-1 border-t border-white/10 px-4 py-2 text-xs text-white/75">
                    <span x-show="item?.owner" x-text="item?.owner"></span>
                    <span x-show="item?.owner" aria-hidden="true">·</span>
                    <span x-text="item?.uploader"></span>
                    <span aria-hidden="true">·</span>
                    <span x-text="item?.date"></span>
                </footer>
            </div>
        </div>
    </template>
</div>
