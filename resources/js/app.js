import './bootstrap';
import './richtext';

import '@tabler/icons-webfont/dist/tabler-icons.min.css';
import '@photo-sphere-viewer/core/index.css';
import '@photo-sphere-viewer/video-plugin/index.css';

/**
 * Salin teks ke clipboard dengan fallback untuk konteks non-secure (HTTP).
 * navigator.clipboard hanya tersedia di HTTPS/localhost.
 */
window.copyToClipboard = (value) => {
    if (window.navigator.clipboard?.writeText) {
        return navigator.clipboard.writeText(value);
    }

    const area = document.createElement('textarea');

    area.value = value;
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    document.execCommand('copy');
    area.remove();
};

/**
 * Kanvas topologi: geser (drag) dan perbesar (roda mouse, tombol) via transform CSS.
 * Posisi node & garis dihitung server-side; helper ini hanya mengelola viewport.
 * Dipakai lewat x-data="topologyCanvas()" pada komponen topology/canvas.
 */window.topologyCanvas = () => ({
    x: 0,
    y: 0,
    scale: 1,

    viewportWidth: 0,
    viewportHeight: 0,

    dragging: false,
    dragStartX: 0,
    dragStartY: 0,
    dragBaseX: 0,
    dragBaseY: 0,

    minimapJumping: false,

    contentObserver: null,

    init() {
        this.$nextTick(() => this.fit());

        // Konten berubah (pencarian/filter/collapse) → muat ulang seluruh topologi.
        if (typeof ResizeObserver === 'function') {
            this.$nextTick(() => {
                this.contentObserver = new ResizeObserver(() => this.fit());
                this.contentObserver.observe(this.$refs.content);
            });
        }
    },

    destroy() {
        this.contentObserver?.disconnect();
        this.contentObserver = null;
    },

    fit() {
        const viewport = this.$refs.viewport;
        const content = this.$refs.content;

        if (! viewport || ! content) {
            return;
        }

        const width = content.offsetWidth;
        const height = content.offsetHeight;

        if (width <= 0 || height <= 0) {
            return;
        }

        this.viewportWidth = viewport.clientWidth;
        this.viewportHeight = viewport.clientHeight;

        this.scale = Math.min(2.5, Math.max(0.2, Math.min(viewport.clientWidth / width, viewport.clientHeight / height, 1)));
        this.x = (viewport.clientWidth - width * this.scale) / 2;
        this.y = (viewport.clientHeight - height * this.scale) / 2;
    },

    zoomAt(event, factor) {
        const viewport = this.$refs.viewport;
        const rect = viewport.getBoundingClientRect();
        const next = Math.min(2.5, Math.max(0.2, this.scale * factor));
        const cursorX = event.clientX - rect.left;
        const cursorY = event.clientY - rect.top;

        this.x = cursorX - ((cursorX - this.x) / this.scale) * next;
        this.y = cursorY - ((cursorY - this.y) / this.scale) * next;
        this.scale = next;
    },

    zoomIn() {
        this.zoomAroundCenter(1.2);
    },

    zoomOut() {
        this.zoomAroundCenter(1 / 1.2);
    },

    zoomAroundCenter(factor) {
        const rect = this.$refs.viewport.getBoundingClientRect();

        this.zoomAt({ clientX: rect.left + rect.width / 2, clientY: rect.top + rect.height / 2 }, factor);
    },

    startPan(event) {
        if (event.button !== undefined && event.button !== 0) {
            return;
        }

        // Seret pada tautan/tombol tetap dianggap klik navigasi.
        if (event.target.closest('a, button')) {
            return;
        }

        this.dragging = true;
        this.dragStartX = event.clientX;
        this.dragStartY = event.clientY;
        this.dragBaseX = this.x;
        this.dragBaseY = this.y;
        event.currentTarget.setPointerCapture?.(event.pointerId);
    },

    movePan(event) {
        if (! this.dragging) {
            return;
        }

        this.x = this.dragBaseX + (event.clientX - this.dragStartX);
        this.y = this.dragBaseY + (event.clientY - this.dragStartY);
    },

    endPan() {
        this.dragging = false;
    },

    minimapPoint(event) {
        const minimap = this.$refs.minimap;
        const svg = minimap?.querySelector('svg');
        const content = this.$refs.content;

        if (! svg || ! content) {
            return null;
        }

        const rect = svg.getBoundingClientRect();
        const x = ((event.clientX - rect.left) / rect.width) * content.offsetWidth;
        const y = ((event.clientY - rect.top) / rect.height) * content.offsetHeight;

        return { x, y };
    },

    jumpMinimap(event) {
        const point = this.minimapPoint(event);
        const viewport = this.$refs.viewport;

        if (! point || ! viewport) {
            return;
        }

        this.x = viewport.clientWidth / 2 - point.x * this.scale;
        this.y = viewport.clientHeight / 2 - point.y * this.scale;
    },

    startMinimapJump(event) {
        if (event.button !== undefined && event.button !== 0) {
            return;
        }

        this.minimapJumping = true;
        this.jumpMinimap(event);
        event.currentTarget.setPointerCapture?.(event.pointerId);
    },

    moveMinimapJump(event) {
        if (this.minimapJumping) {
            this.jumpMinimap(event);
        }
    },

    endMinimapJump() {
        this.minimapJumping = false;
    },
});

/**
 * Lightbox media: zoom/pan gambar datar, pemutar video, dan mode 360
 * (Photo Sphere Viewer di-lazy-load) untuk foto/video equirectangular.
 * Dipakai lewat x-data="mediaViewer()" pada komponen asset/media-viewer.
 */
window.mediaViewer = () => {
    // Instance PSV disimpan di closure agar tidak ikut direaktifkan Alpine.
    let psv = null;

    return {
        items: [],
        index: -1,
        isOpen: false,
        mode: 'flat',
        loading: false,
        panoAvailable: false,
        panoError: false,
        panoZoom: 50,
        panoToken: 0,

        scale: 1,
        x: 0,
        y: 0,

        baseWidth: 0,
        baseHeight: 0,

        dragging: false,
        dragStartX: 0,
        dragStartY: 0,
        dragBaseX: 0,
        dragBaseY: 0,

        pointers: {},
        pinchStartDistance: 0,
        pinchStartScale: 1,
        autoPanoSkipped: false,

        previousOverflow: '',

        init() {
            try {
                this.items = JSON.parse(this.$el.dataset.items || '[]');
            } catch (error) {
                this.items = [];
            }
        },

        get item() {
            return this.items[this.index] ?? null;
        },

        get zoomLabel() {
            return `${Math.round(this.mode === 'pano' ? this.panoZoom : this.scale * 100)}%`;
        },

        open(index) {
            const item = this.items[index];

            if (! item) {
                return;
            }

            this.index = index;
            this.isOpen = true;
            this.autoPanoSkipped = false;
            this.panoError = false;
            this.loading = false;
            this.mode = item.isPano ? 'pano' : 'flat';
            this.panoAvailable = Boolean(item.isPano);
            this.resetFlatZoom();

            this.previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';

            this.$nextTick(() => {
                if (this.mode === 'pano') {
                    this.mountPano();
                }
            });
        },

        close() {
            this.isOpen = false;
            this.destroyViewer();
            this.pauseFlatVideo();
            document.body.style.overflow = this.previousOverflow;
            this.index = -1;
        },

        destroy() {
            this.destroyViewer();
            document.body.style.overflow = this.previousOverflow;
        },

        // ===== Mode datar: zoom & pan =====

        resetFlatZoom() {
            this.scale = 1;
            this.x = 0;
            this.y = 0;
        },

        clampPan() {
            const stage = this.$refs.stage;

            if (! stage) {
                return;
            }

            const maxX = Math.max(0, (this.baseWidth * this.scale - stage.clientWidth) / 2);
            const maxY = Math.max(0, (this.baseHeight * this.scale - stage.clientHeight) / 2);

            this.x = Math.min(maxX, Math.max(-maxX, this.x));
            this.y = Math.min(maxY, Math.max(-maxY, this.y));
        },

        zoomAt(clientX, clientY, factor) {
            const stage = this.$refs.stage;

            if (! stage) {
                return;
            }

            const next = Math.min(8, Math.max(1, this.scale * factor));

            if (Math.abs(next - this.scale) < 0.001) {
                return;
            }

            const rect = stage.getBoundingClientRect();
            const cursorX = clientX - rect.left - rect.width / 2;
            const cursorY = clientY - rect.top - rect.height / 2;

            this.x = cursorX - ((cursorX - this.x) / this.scale) * next;
            this.y = cursorY - ((cursorY - this.y) / this.scale) * next;
            this.scale = next;
            this.clampPan();
        },

        scaleToAt(clientX, clientY, target) {
            const next = Math.min(8, Math.max(1, target));

            if (Math.abs(next - this.scale) < 0.001) {
                return;
            }

            this.zoomAt(clientX, clientY, next / this.scale);
        },

        zoomAroundCenter(factor) {
            const stage = this.$refs.stage;

            if (! stage) {
                return;
            }

            const rect = stage.getBoundingClientRect();

            this.zoomAt(rect.left + rect.width / 2, rect.top + rect.height / 2, factor);
        },

        zoomIn() {
            if (this.mode === 'pano') {
                psv?.zoomIn();

                return;
            }

            this.zoomAroundCenter(1.25);
        },

        zoomOut() {
            if (this.mode === 'pano') {
                psv?.zoomOut();

                return;
            }

            this.zoomAroundCenter(1 / 1.25);
        },

        resetZoom() {
            if (this.mode === 'pano') {
                psv?.animate({ yaw: '0deg', pitch: '0deg', zoom: 50 });
                this.panoZoom = 50;

                return;
            }

            this.resetFlatZoom();
        },

        toggleZoom(event) {
            if (this.mode !== 'flat' || this.item?.type !== 'IMAGE') {
                return;
            }

            if (this.scale > 1.01) {
                this.resetFlatZoom();

                return;
            }

            this.zoomAt(event.clientX, event.clientY, 2.5);
        },

        onWheel(event) {
            if (this.mode !== 'flat' || this.item?.type !== 'IMAGE') {
                return;
            }

            event.preventDefault();
            this.zoomAt(event.clientX, event.clientY, event.deltaY < 0 ? 1.15 : 1 / 1.15);
        },

        onPointerDown(event) {
            if (this.mode !== 'flat' || this.item?.type !== 'IMAGE') {
                return;
            }

            this.pointers[event.pointerId] = { x: event.clientX, y: event.clientY };

            const ids = Object.keys(this.pointers);

            if (ids.length === 2) {
                const [a, b] = ids.map((id) => this.pointers[id]);

                this.pinchStartDistance = Math.hypot(a.x - b.x, a.y - b.y) || 1;
                this.pinchStartScale = this.scale;
                this.dragging = false;

                return;
            }

            if (ids.length > 2 || this.scale <= 1) {
                return;
            }

            this.dragging = true;
            this.dragStartX = event.clientX;
            this.dragStartY = event.clientY;
            this.dragBaseX = this.x;
            this.dragBaseY = this.y;
            event.currentTarget.setPointerCapture?.(event.pointerId);
        },

        onPointerMove(event) {
            if (this.mode !== 'flat' || this.item?.type !== 'IMAGE') {
                return;
            }

            if (! (event.pointerId in this.pointers)) {
                return;
            }

            this.pointers[event.pointerId] = { x: event.clientX, y: event.clientY };

            const ids = Object.keys(this.pointers);

            if (ids.length >= 2) {
                const [a, b] = ids.map((id) => this.pointers[id]);
                const distance = Math.hypot(a.x - b.x, a.y - b.y) || 1;

                this.scaleToAt(
                    (a.x + b.x) / 2,
                    (a.y + b.y) / 2,
                    this.pinchStartScale * (distance / this.pinchStartDistance),
                );

                return;
            }

            if (! this.dragging) {
                return;
            }

            this.x = this.dragBaseX + (event.clientX - this.dragStartX);
            this.y = this.dragBaseY + (event.clientY - this.dragStartY);
            this.clampPan();
        },

        onPointerUp(event) {
            delete this.pointers[event.pointerId];

            if (Object.keys(this.pointers).length < 2) {
                this.pinchStartDistance = 0;
            }

            if (Object.keys(this.pointers).length === 0) {
                this.dragging = false;
            }
        },

        onFlatImageLoad(event) {
            const image = event.target;

            this.baseWidth = image.clientWidth;
            this.baseHeight = image.clientHeight;
            this.clampPan();

            if (! this.isEquirectRatio(image.naturalWidth, image.naturalHeight)) {
                return;
            }

            this.panoAvailable = true;

            if (! this.item?.isPano && ! this.autoPanoSkipped) {
                this.switchToPano();
            }
        },

        onFlatVideoMetadata(event) {
            if (this.isEquirectRatio(event.target.videoWidth, event.target.videoHeight)) {
                this.panoAvailable = true;

                if (! this.item?.isPano && ! this.autoPanoSkipped) {
                    this.switchToPano();
                }
            }
        },

        isEquirectRatio(width, height) {
            if (! width || ! height) {
                return false;
            }

            const ratio = width / height;

            return ratio >= 1.9 && ratio <= 2.1;
        },

        pauseFlatVideo() {
            this.$refs.flatVideo?.pause?.();
        },

        onKeydown(event) {
            if (! this.isOpen) {
                return;
            }

            if (event.key === 'Escape') {
                this.close();

                return;
            }

            if (this.item?.type !== 'IMAGE') {
                return;
            }

            if (event.key === '+' || event.key === '=') {
                event.preventDefault();
                this.zoomIn();
            } else if (event.key === '-') {
                event.preventDefault();
                this.zoomOut();
            } else if (event.key === '0') {
                event.preventDefault();
                this.resetZoom();
            }
        },

        // ===== Mode 360 =====

        toggleMode() {
            if (! this.panoAvailable) {
                return;
            }

            this.autoPanoSkipped = true;

            if (this.mode === 'pano') {
                this.mode = 'flat';
                this.destroyViewer();
                this.$nextTick(() => this.pauseFlatVideo());

                return;
            }

            this.switchToPano();
        },

        switchToPano() {
            this.mode = 'pano';
            this.pauseFlatVideo();
            this.$nextTick(() => this.mountPano());
        },

        async mountPano() {
            if (psv || ! this.isOpen || this.mode !== 'pano' || ! this.item) {
                return;
            }

            const stage = this.$refs.panoStage;

            if (! stage) {
                return;
            }

            const token = ++this.panoToken;

            this.loading = true;
            this.panoError = false;

            try {
                const core = await import('@photo-sphere-viewer/core');

                const options = {
                    container: stage,
                    navbar: false,
                    minFov: 30,
                    maxFov: 90,
                    defaultZoomLvl: 50,
                    mousewheel: true,
                    touchmoveTwoFingers: false,
                    canvasBackground: '#000',
                    loadingTxt: 'Memuat panorama...',
                    lang: { loading: 'Memuat panorama...', webglError: 'Browser tidak mendukung WebGL.' },
                    rendererParameters: { antialias: false, powerPreference: 'high-performance' },
                };

                let viewer;

                if (this.item.type === 'VIDEO') {
                    const [{ VideoPlugin }, { EquirectangularVideoAdapter }] = await Promise.all([
                        import('@photo-sphere-viewer/video-plugin'),
                        import('@photo-sphere-viewer/equirectangular-video-adapter'),
                    ]);

                    viewer = new core.Viewer({
                        ...options,
                        adapter: EquirectangularVideoAdapter.withConfig({ autoplay: false, muted: false }),
                        panorama: { source: this.item.url },
                        plugins: [[VideoPlugin, { bigbutton: true, progressbar: true }]],
                        navbar: ['videoPlay', 'videoVolume', 'videoTime'],
                    });
                } else {
                    viewer = new core.Viewer({
                        ...options,
                        panorama: this.item.url,
                    });
                }

                if (token !== this.panoToken || ! this.isOpen || this.mode !== 'pano') {
                    viewer.destroy();

                    return;
                }

                psv = viewer;

                viewer.addEventListener('ready', () => {
                    this.loading = false;
                    this.panoZoom = viewer.getZoomLevel();
                }, { once: true });

                viewer.addEventListener('zoom-updated', ({ zoomLevel }) => {
                    this.panoZoom = zoomLevel;
                });
            } catch (error) {
                console.error('Gagal memuat viewer 360:', error);
                this.loading = false;
                this.panoError = true;
            }
        },

        forceFlat() {
            this.mode = 'flat';
            this.panoError = false;
            this.destroyViewer();
        },

        destroyViewer() {
            this.panoToken++;

            if (psv) {
                psv.destroy();
                psv = null;
            }

            this.loading = false;
        },
    };
};

function getStoredTheme() {
    const theme = localStorage.getItem('theme');

    return theme === 'dark' || theme === 'light' ? theme : null;
}

function applyTheme(theme) {
    document.documentElement.dataset.theme = theme;

    // Samakan cookie agar render server dan navigasi berikutnya memakai tema yang sama.
    document.cookie = 'theme=' + theme + '; path=/; max-age=31536000; samesite=lax';
}

document.addEventListener('livewire:navigating', (event) => {
    if (typeof event.detail?.onSwap !== 'function') {
        return;
    }

    event.detail.onSwap(() => {
        const theme = getStoredTheme();

        if (theme !== null) {
            applyTheme(theme);
        }
    });
});

document.addEventListener('livewire:navigated', () => {
    const theme = getStoredTheme();

    if (theme === null) {
        return;
    }

    applyTheme(theme);

    // Alpine sudah menginisialisasi halaman tujuan; sinkronkan state ikon toggle.
    window.dispatchEvent(new CustomEvent('theme-sync', {
        detail: { dark: theme === 'dark' },
    }));
});
