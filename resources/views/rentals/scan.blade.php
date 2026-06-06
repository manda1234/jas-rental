@extends('layouts.app')

@section('title', 'Scan QR Code')
@section('page-title', 'Scan QR Code')
@section('subtitle', 'Scan QR untuk melihat atau memproses pengembalian')

@section('content')
    <div class="max-w-2xl mx-auto space-y-5" x-data="qrScanner()">

        <!-- Scanner Card -->
        <div class="card p-6">
            <div class="text-center mb-6">
                <div class="inline-flex w-16 h-16 rounded-2xl items-center justify-center mb-3"
                    style="background: linear-gradient(135deg, #D6B98C20, #D6B98C40)">
                    <i data-lucide="scan-qr-code" class="w-8 h-8" style="color: #D6B98C"></i>
                </div>
                <h2 class="font-playfair text-xl font-semibold" style="color: var(--text-dark)">Scan QR Transaksi</h2>
                <p class="text-sm mt-1" style="color: var(--text-soft)">Arahkan kamera ke QR code pada struk atau barang</p>
            </div>

            <!-- Camera Area -->
            <div class="relative rounded-2xl overflow-hidden mb-4" style="background: #1A1612;">
                <video id="qr-video" class="w-full" style="max-height: 300px; object-fit: cover;" autoplay
                    playsinline></video>

                <!-- Scanning overlay -->
                <div class="absolute inset-0 flex items-center justify-center" x-show="!scanning">
                    <div class="text-center">
                        <i data-lucide="camera-off" class="w-10 h-10 mx-auto mb-3" style="color: rgba(214,185,140,0.5)"></i>
                        <p class="text-sm" style="color: rgba(255,255,255,0.6)">Kamera belum aktif</p>
                    </div>
                </div>

                <!-- Scan frame -->
                <div x-show="scanning" class="absolute inset-0 flex items-center justify-center">
                    <div class="relative w-48 h-48">
                        <!-- Corners -->
                        <div class="absolute top-0 left-0 w-8 h-8 border-t-3 border-l-3 rounded-tl-lg"
                            style="border-color: #D6B98C; border-width: 3px 0 0 3px;"></div>
                        <div class="absolute top-0 right-0 w-8 h-8 border-t-3 border-r-3 rounded-tr-lg"
                            style="border-color: #D6B98C; border-width: 3px 3px 0 0;"></div>
                        <div class="absolute bottom-0 left-0 w-8 h-8 border-b-3 border-l-3 rounded-bl-lg"
                            style="border-color: #D6B98C; border-width: 0 0 3px 3px;"></div>
                        <div class="absolute bottom-0 right-0 w-8 h-8 border-b-3 border-r-3 rounded-br-lg"
                            style="border-color: #D6B98C; border-width: 0 3px 3px 0;"></div>
                        <!-- Scan line -->
                        <div class="absolute left-1 right-1 h-0.5 scan-line"
                            style="background: linear-gradient(90deg, transparent, #D6B98C, transparent);"></div>
                    </div>
                </div>
            </div>

            <canvas id="qr-canvas" class="hidden"></canvas>

            <!-- Buttons -->
            <div class="flex gap-3">
                <button x-show="!scanning" @click="startCamera()" class="btn-primary flex-1 justify-center">
                    <i data-lucide="camera" class="w-4 h-4"></i>
                    Aktifkan Kamera
                </button>
                <button x-show="scanning" @click="stopCamera()" class="btn-secondary flex-1 justify-center">
                    <i data-lucide="camera-off" class="w-4 h-4"></i>
                    Matikan Kamera
                </button>
            </div>
        </div>

        <!-- Manual Input -->
        <div class="card p-6">
            <h3 class="font-playfair font-semibold text-sm mb-4" style="color: var(--text-dark)">Input Manual</h3>
            <p class="text-xs mb-3" style="color: var(--text-soft)">Masukkan nomor invoice secara manual jika QR tidak
                terscan</p>
            <form @submit.prevent="searchManual" class="flex gap-3">
                <input type="text" x-model="manualInvoice" placeholder="Contoh: INV20240101010001"
                    class="form-input flex-1 font-mono">
                <button type="submit" class="btn-primary" :disabled="!manualInvoice">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    Cari
                </button>
            </form>
        </div>

        <!-- Result -->
        <template x-if="result">
            <div class="card p-6 animate-fade-in">
                <div class="flex items-center gap-2 mb-4">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center" style="background: #F0FDF4">
                        <i data-lucide="check-circle" class="w-4 h-4" style="color: #15803D"></i>
                    </div>
                    <h3 class="font-playfair font-semibold text-base" style="color: var(--text-dark)">Data Transaksi
                        Ditemukan</h3>
                </div>
                <div id="scan-result-container" x-html="result"></div>
            </div>
        </template>

        <!-- Error -->
        <template x-if="error">
            <div class="p-4 rounded-xl flex items-center gap-3 animate-fade-in"
                style="background: #FFF1F0; border: 1px solid #FECACA">
                <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0" style="color: #C0392B"></i>
                <div>
                    <p class="font-semibold text-sm" style="color: #C0392B">Transaksi Tidak Ditemukan</p>
                    <p class="text-xs mt-0.5" style="color: #E74C3C" x-text="error"></p>
                </div>
            </div>
        </template>

    </div>
@endsection

@push('styles')
    <style>
        @keyframes scanLine {
            0% {
                top: 4px;
            }

            50% {
                top: calc(100% - 4px);
            }

            100% {
                top: 4px;
            }
        }

        .scan-line {
            animation: scanLine 2s ease-in-out infinite;
        }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <script>
        function qrScanner() {
            return {
                scanning: false,
                manualInvoice: '',
                result: null,
                error: null,
                videoStream: null,
                scanInterval: null,

                async startCamera() {
                    try {
                        this.result = null;
                        this.error = null;
                        const video = document.getElementById('qr-video');
                        this.videoStream = await navigator.mediaDevices.getUserMedia({
                            video: {
                                facingMode: 'environment',
                                width: {
                                    ideal: 1280
                                },
                                height: {
                                    ideal: 720
                                }
                            }
                        });
                        video.srcObject = this.videoStream;
                        this.scanning = true;

                        // Start scanning loop
                        this.scanInterval = setInterval(() => this.scanFrame(), 300);
                    } catch (err) {
                        this.error = 'Tidak dapat mengakses kamera: ' + err.message;
                    }
                },

                stopCamera() {
                    if (this.videoStream) {
                        this.videoStream.getTracks().forEach(t => t.stop());
                        this.videoStream = null;
                    }
                    if (this.scanInterval) {
                        clearInterval(this.scanInterval);
                        this.scanInterval = null;
                    }
                    this.scanning = false;
                },

                scanFrame() {
                    const video = document.getElementById('qr-video');
                    const canvas = document.getElementById('qr-canvas');
                    if (!video || video.readyState !== video.HAVE_ENOUGH_DATA) return;

                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

                    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const code = jsQR(imageData.data, imageData.width, imageData.height, {
                        inversionAttempts: 'dontInvert',
                    });

                    if (code) {
                        this.stopCamera();
                        this.processQrData(code.data);
                    }
                },

                async processQrData(data) {
                    let invoice = data;

                    const matchPath = data.match(/\/rentals\/scan\/([A-Z0-9]+)/);
                    const matchQuery = data.match(/\/rentals\/scan\?([A-Z0-9]+)/);
                    const matchParam = data.match(/[?&]invoice=([A-Z0-9]+)/i);

                    if (matchPath) invoice = matchPath[1];
                    else if (matchQuery) invoice = matchQuery[1];
                    else if (matchParam) invoice = matchParam[1];

                    await this.fetchRental(invoice);
                },

                async searchManual() {
                    if (!this.manualInvoice.trim()) return;
                    await this.fetchRental(this.manualInvoice.trim().toUpperCase());
                },

                async fetchRental(invoice) {
                    this.result = null;
                    this.error = null;

                    try {
                        const res = await fetch(`/rentals/scan/${invoice}`, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'text/html'
                            }
                        });

                     if (!res.ok) {
                        if (res.status === 404) {
                            this.error = `Invoice "${invoice}" tidak ditemukan dalam sistem.`;
                        } else {
                            this.error = `Terjadi kesalahan server (${res.status}). Coba buka langsung di browser.`;
                        }
                        return;
                    }

                        const parser = new DOMParser();
                        const doc = parser.parseFromString(await res.text(), 'text/html');
                        const content = doc.querySelector('#scan-result-content');
                        this.result = content ? content.innerHTML :
                            `<p class="text-sm">Data ditemukan. <a href="/rentals/scan/${invoice}" class="text-amber-600 font-semibold">Lihat detail →</a></p>`;

                        // Redirect to scan result page
                        window.location.href = `/rentals/scan/${invoice}`;

                    } catch (err) {
                        this.error = 'Gagal memproses: ' + err.message;
                    }
                }
            }
        }
    </script>
@endpush
