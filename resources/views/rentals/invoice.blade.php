@extends('layouts.app')

@section('title', 'Invoice ' . $rental->invoice_number)
@section('page-title', 'Invoice Penyewaan')
@section('subtitle', $rental->invoice_number)

@section('content')
<div class="space-y-4">

    <!-- Action Bar -->
    <div class="flex items-center justify-between">
        <a href="{{ route('rentals.show', $rental) }}" class="btn-secondary">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali
        </a>
        <div class="flex items-center gap-2">
            <a href="{{ route('rentals.thermal', $rental) }}" target="_blank" class="btn-secondary">
                <i data-lucide="receipt" class="w-4 h-4"></i>
                Nota Thermal
            </a>
            <a href="{{ route('rentals.pdf', $rental) }}" class="btn-secondary">
                <i data-lucide="file-down" class="w-4 h-4"></i>
                Download PDF
            </a>
            <a href="{{ route('rentals.whatsapp', $rental) }}" target="_blank" class="btn-secondary" style="color: #25D366">
                <i data-lucide="message-circle" class="w-4 h-4"></i>
                Kirim WhatsApp
            </a>
            <button onclick="window.print()" class="btn-primary">
                <i data-lucide="printer" class="w-4 h-4"></i>
                Print
            </button>
        </div>
    </div>

    <!-- Invoice Card -->
    <div class="card p-8 max-w-4xl mx-auto print:shadow-none print:border-none" id="invoice-content">

        <!-- Header -->
        <div class="flex justify-between items-start pb-6 border-b-2" style="border-color: #D6B98C">
            <div>
                <h1 class="font-playfair text-2xl font-bold" style="color: #2B2520">{{ config('app.name') }}</h1>
                <p class="text-xs font-semibold tracking-widest mt-1" style="color: #D6B98C">PREMIUM SUIT RENTAL</p>
                <div class="mt-3 text-xs leading-6" style="color: #6B6B6B">
                    <p class="font-semibold" style="color: #2B2B2B">{{ $rental->branch->name }}</p>
                    <p>{{ $rental->branch->address }}</p>
                    @if($rental->branch->phone)<p>Telp: {{ $rental->branch->phone }}</p>@endif
                    @if($rental->branch->email)<p>Email: {{ $rental->branch->email }}</p>@endif
                </div>
            </div>
            <div class="text-right">
                <p class="text-3xl font-bold tracking-wider" style="color: #D6B98C">INVOICE</p>
                <p class="font-mono font-bold text-lg mt-1" style="color: #2B2B2B">{{ $rental->invoice_number }}</p>
                <p class="text-xs mt-1" style="color: #6B6B6B">{{ $rental->created_at->format('d F Y, H:i') }} WIB</p>

                <!-- Status badge -->
                <div class="mt-3 inline-block px-4 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider
                    {{ match($rental->payment_status) { 'paid' => 'bg-green-100 text-green-700', 'partial' => 'bg-yellow-100 text-yellow-700', default => 'bg-red-100 text-red-600' } }}">
                    {{ $rental->payment_status_label }}
                </div>
            </div>
        </div>

        <!-- Info Grid -->
        <div class="grid grid-cols-3 gap-6 py-6 border-b" style="border-color: var(--border)">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider mb-3" style="color: #D6B98C">Tagihan Kepada</p>
                <p class="font-bold" style="color: #2B2B2B">{{ $rental->customer->name }}</p>
                <p class="text-sm mt-1" style="color: #6B6B6B">{{ $rental->customer->phone }}</p>
                @if($rental->customer->address)
                <p class="text-sm mt-1 leading-5" style="color: #6B6B6B">{{ $rental->customer->address }}</p>
                @endif
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider mb-3" style="color: #D6B98C">Jadwal</p>
                <div class="space-y-2">
                    <div>
                        <p class="text-xs" style="color: #6B6B6B">Tanggal Mulai</p>
                        <p class="font-semibold text-sm" style="color: #2B2B2B">{{ $rental->rental_date->format('d F Y') }}</p>
                    </div>
                    <div>
                        <p class="text-xs" style="color: #6B6B6B">Jatuh Tempo</p>
                        <p class="font-semibold text-sm" style="color: #2B2B2B">{{ $rental->return_due_date->format('d F Y') }}</p>
                    </div>
                    <div>
                        <p class="text-xs" style="color: #6B6B6B">Durasi</p>
                        <p class="font-semibold text-sm" style="color: #2B2B2B">{{ $rental->duration_days }} Hari</p>
                    </div>
                </div>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider mb-3" style="color: #D6B98C">Info Transaksi</p>
                <div class="space-y-2">
                    <div>
                        <p class="text-xs" style="color: #6B6B6B">Diproses Oleh</p>
                        <p class="font-semibold text-sm" style="color: #2B2B2B">{{ $rental->createdBy->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs" style="color: #6B6B6B">Cabang</p>
                        <p class="font-semibold text-sm" style="color: #2B2B2B">{{ $rental->branch->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs" style="color: #6B6B6B">Status Penyewaan</p>
                        <span class="badge badge-{{ $rental->status_badge_color }} mt-0.5">{{ $rental->status_label }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <div class="py-6">
            <table class="w-full elegant-table">
                <thead>
                    <tr>
                        <th class="text-left w-8">#</th>
                        <th class="text-left">Nama Barang</th>
                        <th class="text-left">Ukuran</th>
                        <th class="text-left">Warna</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Harga/Hari</th>
                        <th class="text-center">Hari</th>
                        <th class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rental->items as $i => $item)
                    <tr>
                        <td class="text-xs" style="color: #6B6B6B">{{ $i + 1 }}</td>
                        <td>
                            <p class="font-semibold" style="color: #2B2B2B">{{ $item->product_name }}</p>
                            @if($item->is_returned)
                            <span class="badge badge-green mt-0.5">Sudah Dikembalikan</span>
                            @endif
                        </td>
                        <td style="color: #6B6B6B">{{ $item->product_size ?? '-' }}</td>
                        <td style="color: #6B6B6B">{{ $item->product_color ?? '-' }}</td>
                        <td class="text-center font-semibold" style="color: #2B2B2B">{{ $item->quantity }}</td>
                        <td class="text-right" style="color: #2B2B2B">Rp {{ number_format($item->price_per_day, 0, ',', '.') }}</td>
                        <td class="text-center" style="color: #2B2B2B">{{ $item->duration_days }}</td>
                        <td class="text-right font-bold" style="color: #2B2B2B">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Totals + QR -->
        <div class="flex justify-between items-end pt-4 border-t" style="border-color: var(--border)">

            <!-- QR Code -->
            @if($rental->qr_code)
            <div class="text-center">
                <img src="{{ asset('storage/' . $rental->qr_code) }}" alt="QR" class="w-24 h-24 mx-auto">
                <p class="text-xs mt-1" style="color: #6B6B6B">Scan untuk verifikasi</p>
            </div>
            @else
            <div></div>
            @endif

            <!-- Total -->
            <div class="w-64">
                <div class="space-y-2">
                    <div class="flex justify-between text-sm">
                        <span style="color: #6B6B6B">Subtotal</span>
                        <span style="color: #2B2B2B">Rp {{ number_format($rental->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($rental->discount > 0)
                    <div class="flex justify-between text-sm">
                        <span style="color: #6B6B6B">Diskon</span>
                        <span style="color: #E74C3C">-Rp {{ number_format($rental->discount, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    @if($rental->late_fee > 0)
                    <div class="flex justify-between text-sm">
                        <span style="color: #6B6B6B">Denda Keterlambatan</span>
                        <span style="color: #E74C3C">+Rp {{ number_format($rental->late_fee, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between items-center pt-3 border-t-2" style="border-color: #D6B98C">
                        <span class="font-bold text-base" style="color: #2B2B2B">TOTAL</span>
                        <span class="font-bold text-xl font-playfair" style="color: #D6B98C">Rp {{ number_format($rental->total_amount, 0, ',', '.') }}</span>
                    </div>
                    @if($rental->paid_amount > 0)
                    <div class="flex justify-between text-sm">
                        <span style="color: #6B6B6B">Dibayar</span>
                        <span style="color: #15803D; font-weight: 600">Rp {{ number_format($rental->paid_amount, 0, ',', '.') }}</span>
                    </div>
                    @if($rental->remaining_amount > 0)
                    <div class="flex justify-between text-sm font-bold">
                        <span style="color: #C0392B">Sisa Tagihan</span>
                        <span style="color: #C0392B">Rp {{ number_format($rental->remaining_amount, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    @endif
                </div>
            </div>
        </div>

        <!-- Terms & Signature -->
        <div class="flex justify-between items-end mt-8 pt-6 border-t" style="border-color: var(--border)">
            <div class="text-xs leading-6" style="color: #6B6B6B">
                <p class="font-semibold text-sm mb-2" style="color: #2B2B2B">Syarat & Ketentuan:</p>
                <p>1. Barang wajib dikembalikan sesuai tanggal jatuh tempo.</p>
                <p>2. Keterlambatan pengembalian dikenakan denda 50% per hari.</p>
                <p>3. Kerusakan / kehilangan menjadi tanggung jawab penyewa.</p>
                <p>4. Jaminan dikembalikan setelah barang kembali dalam kondisi baik.</p>
            </div>
            <div class="text-center">
                <div style="height: 60px; border-bottom: 1px solid #2B2B2B; width: 160px;"></div>
                <p class="text-xs mt-2" style="color: #6B6B6B">{{ $rental->createdBy->name }}</p>
                <p class="text-xs" style="color: #6B6B6B">Petugas / Admin</p>
            </div>
        </div>

        <!-- Bottom -->
        <div class="mt-8 text-center border-t pt-4" style="border-color: var(--border)">
            <p class="text-xs" style="color: #6B6B6B">Dokumen dicetak otomatis • {{ config('app.name') }} • {{ now()->format('d M Y H:i') }} WIB</p>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
@media print {
    .sidebar, header, .btn-primary, .btn-secondary, nav { display: none !important; }
    main { padding: 0 !important; margin: 0 !important; }
    .card { box-shadow: none !important; border: none !important; }
    #invoice-content { max-width: 100% !important; }
}
</style>
@endpush
