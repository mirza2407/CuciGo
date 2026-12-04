export function qrScanner() {
    let root;
    let scanner;
    let pending;
    let stopping;
    let lastValue;
    let lastScan = 0;
    let closed = false;
    let exitHandler;

    return {
        active: false,
        starting: false,
        resolving: false,
        cameras: [],
        cameraId: '',
        message: '',
        init() {
            root = this.$el;
            exitHandler = () => { void this.stop(); };
            window.addEventListener('pagehide', exitHandler);
        },
        destroy() {
            window.removeEventListener('pagehide', exitHandler);
            void this.stop();
        },
        async activate() {
            if (!navigator.mediaDevices?.getUserMedia) {
                this.message = 'Kamera tidak tersedia. Gunakan pencarian manual.';
                return;
            }
            if (this.starting || this.active) return;

            closed = false;
            this.starting = true;
            this.message = '';
            lastValue = undefined;
            try {
                const { Html5Qrcode, Html5QrcodeSupportedFormats } = await import('html5-qrcode');
                if (closed) return;
                this.cameras = await Html5Qrcode.getCameras();
                if (closed) return;
                if (!this.cameras.length) {
                    this.message = 'Kamera tidak ditemukan. Gunakan pencarian manual.';
                    return;
                }
                this.cameraId ||= this.cameras.find(({ label }) => /back|rear|environment|belakang/i.test(label))?.id ?? this.cameras[0].id;
                scanner ??= new Html5Qrcode(this.$refs.reader.id, {
                    formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
                    verbose: false,
                });
                await this.startCamera();
            } catch {
                if (!closed) this.message = 'Kamera tidak dapat dibuka. Periksa izin kamera atau cari kode order secara manual.';
            } finally {
                this.starting = false;
            }
        },
        async startCamera() {
            const config = {
                fps: 8,
                qrbox: (width, height) => {
                    const side = Math.floor(Math.min(width, height) * 0.68);
                    return { width: side, height: side };
                },
            };
            pending = scanner.start(this.cameraId, config, (value) => { void this.resolve(value); }, () => {});
            try {
                await pending;
                if (!closed) this.active = true;
            } finally {
                pending = undefined;
            }
        },
        async switchCamera() {
            if (!this.active || this.starting || this.resolving) return;
            const selected = this.cameraId;
            await this.stop();
            this.cameraId = selected;
            await this.activate();
        },
        async stop() {
            closed = true;
            stopping ??= (async () => {
                if (pending) await pending.catch(() => {});
                if (scanner?.isScanning) {
                    try {
                        await scanner.stop();
                    } catch {
                        const stream = this.$refs.reader?.querySelector('video')?.srcObject;
                        stream?.getTracks().forEach((track) => track.stop());
                        scanner = undefined;
                        this.$refs.reader?.replaceChildren();
                    }
                }
                scanner?.clear();
                this.active = false;
            })();
            try {
                await stopping;
            } finally {
                stopping = undefined;
            }
        },
        async resolve(value) {
            if (closed || this.resolving || !this.active) return;

            const now = performance.now();
            if (value === lastValue && now - lastScan < 2500) return;

            lastValue = value;
            lastScan = now;
            this.resolving = true;
            this.message = 'Memeriksa kode QR…';

            try {
                const response = await fetch(root.dataset.resolver, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({ mode: 'scan', payload: value }),
                });
                if (closed) return;

                const result = await response.json();
                const prefix = new URL(root.dataset.resolver, window.location.origin).pathname.replace(/scan$/, 'orders/');
                const id = typeof result.url === 'string' && result.url.startsWith(prefix) ? result.url.slice(prefix.length) : '';
                if (response.ok && /^\d+$/.test(id)) {
                    await this.stop();
                    window.location.assign(result.url);
                    return;
                }

                this.message = result.errors?.payload?.[0] ?? 'QR Code tidak dapat dipindai. Gunakan pencarian manual.';
            } catch {
                if (!closed) this.message = 'Kode QR tidak dapat diperiksa. Coba kembali atau gunakan pencarian manual.';
            } finally {
                this.resolving = false;
            }
        },
    };
}
