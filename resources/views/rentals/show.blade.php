@extends('layouts.app')

@section('title', 'Detail Penyewaan ' . $rental->invoice_number)
@section('page-title', 'Detail Penyewaan')
@section('subtitle', $rental->invoice_number)

@push('styles')
<style>
    [x-cloak] { display: none !important; }
</style>
@endpush

@section('content')
<div class="space-y-4" x-data="rentalDetail()">

    {{-- ===== ACTION BAR ===== --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
        {{-- Row 1: back + main actions --}}
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('rentals.index') }}" class="btn-secondary text-sm">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span class="hidden sm:inline">Kembali</span>
            </a>

            @if(in_array($rental->rental_status, ['waiting', 'active', 'overdue']))
            <button @click="openPayment()" class="btn-primary text-sm">
                <i data-lucide="credit-card" class="w-4 h-4"></i>
                Bayar
            </button>
            @endif

            @if(in_array($rental->rental_status, ['active', 'overdue']) && $rental->payment_status === 'paid')
            <button @click="openReturn()" class="btn-primary text-sm"
                    style="background: linear-gradient(135deg, #10B981, #059669); box-shadow: 0 2px 8px rgba(16,185,129,0.3)">
                <i data-lucide="package-check" class="w-4 h-4"></i>
                <span class="hidden xs:inline">Proses Pengembalian</span>
                <span class="xs:hidden">Kembali</span>
            </button>
            @endif
        </div>

        {{-- Row 2: secondary actions --}}
        <div class="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0 sm:flex sm:gap-2">
            <div class="flex items-center gap-2 w-max sm:w-auto">
                <a href="{{ route('rentals.invoice', $rental) }}" class="btn-secondary text-sm whitespace-nowrap">
                    <i data-lucide="printer" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Print Invoice</span>
                    <span class="sm:hidden">Invoice</span>
                </a>
                <a href="{{ route('rentals.thermal', $rental) }}" target="_blank" class="btn-secondary text-sm whitespace-nowrap">
                    <i data-lucide="receipt" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Nota Thermal</span>
                    <span class="sm:hidden">Nota</span>
                </a>
                <a href="{{ route('rentals.pdf', $rental) }}" class="btn-secondary text-sm whitespace-nowrap">
                    <i data-lucide="file-down" class="w-4 h-4"></i>
                    PDF
                </a>
                <a href="{{ route('rentals.whatsapp', $rental) }}" target="_blank"
                   class="btn-secondary text-sm whitespace-nowrap" style="color: #25D366; border-color: #25D366">
                    <i data-lucide="message-circle" class="w-4 h-4"></i>
                    WA
                </a>
                @if(in_array($rental->rental_status, ['active', 'overdue']))
                <a href="{{ route('rentals.reminder', $rental) }}" target="_blank"
                   class="btn-secondary text-sm whitespace-nowrap" style="color: #F59E0B; border-color: #F59E0B">
                    <i data-lucide="bell" class="w-4 h-4"></i>
                    Reminder
                </a>
                @endif
            </div>
        </div>
    </div>

    {{-- ===== OVERDUE BANNER ===== --}}
    @if($rental->rental_status === 'overdue')
    <div class="flex items-center gap-3 p-4 rounded-xl border" style="background: #FFF1F0; border-color: #FECACA;">
        <i data-lucide="alert-triangle" class="w-5 h-5 flex-shrink-0" style="color: #C0392B"></i>
        <div>
            <p class="font-semibold text-sm" style="color: #C0392B">Penyewaan Melewati Jatuh Tempo!</p>
            <p class="text-sm" style="color: #E74C3C">Sudah <strong>{{ $rental->overdue_days }} hari</strong> terlambat dari {{ $rental->return_due_date->format('d M Y') }}</p>
        </div>
    </div>
    @endif

    {{-- ===== MAIN GRID ===== --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5">

        {{-- Left / Main --}}
        <div class="lg:col-span-2 space-y-4 sm:space-y-5">

            {{-- Transaction Info --}}
            <div class="card p-4 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-5">
                    <div>
                        <h3 class="font-playfair font-semibold text-base" style="color: var(--text-dark)">Informasi Transaksi</h3>
                        <p class="font-mono text-sm mt-0.5" style="color: var(--primary)">{{ $rental->invoice_number }}</p>
                    </div>
                    <div class="flex gap-2 flex-wrap">
                        <span class="badge badge-{{ $rental->status_badge_color }}">{{ $rental->status_label }}</span>
                        <span class="badge {{ match($rental->payment_status) { 'paid' => 'badge-green', 'partial' => 'badge-yellow', default => 'badge-red' } }}">
                            {{ $rental->payment_status_label }}
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                    <div>
                        <p class="text-xs" style="color: var(--text-soft)">Tanggal Sewa</p>
                        <p class="font-semibold text-sm mt-0.5" style="color: var(--text-dark)">{{ $rental->rental_date->format('d M Y') }}</p>
                    </div>
                    <div>
                        <p class="text-xs" style="color: var(--text-soft)">Jatuh Tempo</p>
                        <p class="font-semibold text-sm mt-0.5 {{ $rental->rental_status === 'overdue' ? 'text-red-500' : '' }}"
                           style="{{ $rental->rental_status !== 'overdue' ? 'color: var(--text-dark)' : '' }}">
                            {{ $rental->return_due_date->format('d M Y') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs" style="color: var(--text-soft)">Durasi</p>
                        <p class="font-semibold text-sm mt-0.5" style="color: var(--text-dark)">{{ $rental->duration_days }} Hari</p>
                    </div>
                    @if($rental->actual_return_date)
                    <div>
                        <p class="text-xs" style="color: var(--text-soft)">Tgl. Kembali</p>
                        <p class="font-semibold text-sm mt-0.5" style="color: #10B981">{{ $rental->actual_return_date->format('d M Y') }}</p>
                    </div>
                    @endif
                    <div>
                        <p class="text-xs" style="color: var(--text-soft)">Dibuat Oleh</p>
                        <p class="font-semibold text-sm mt-0.5" style="color: var(--text-dark)">{{ $rental->createdBy->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs" style="color: var(--text-soft)">Cabang</p>
                        <p class="font-semibold text-sm mt-0.5" style="color: var(--text-dark)">{{ $rental->branch->name }}</p>
                    </div>
                </div>

                @if($rental->notes)
                <div class="mt-4 p-3 rounded-lg" style="background: var(--bg-main)">
                    <p class="text-xs" style="color: var(--text-soft)">Catatan</p>
                    <p class="text-sm mt-0.5" style="color: var(--text-dark)">{{ $rental->notes }}</p>
                </div>
                @endif
            </div>

            {{-- Rental Items Table --}}
            <div class="card overflow-hidden">
                <div class="p-4 sm:p-5 border-b" style="border-color: var(--border)">
                    <h3 class="font-playfair font-semibold text-base" style="color: var(--text-dark)">Barang Disewa</h3>
                </div>

                {{-- Desktop table --}}
                <div class="hidden sm:block overflow-x-auto">
                    <table class="w-full elegant-table">
                        <thead>
                            <tr>
                                <th class="text-left">#</th>
                                <th class="text-left">Barang</th>
                                <th class="text-center">Qty</th>
                                <th class="text-right">Harga/Hari</th>
                                <th class="text-center">Hari</th>
                                <th class="text-right">Subtotal</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rental->items as $i => $item)
                            <tr>
                                <td class="text-xs" style="color: var(--text-soft)">{{ $i + 1 }}</td>
                                <td>
                                    <p class="font-medium" style="color: var(--text-dark)">{{ $item->product_name }}</p>
                                    <p class="text-xs mt-0.5" style="color: var(--text-soft)">
                                        {{ $item->product_size ? 'Uk: ' . $item->product_size : '' }}
                                        {{ $item->product_color ? '· ' . $item->product_color : '' }}
                                    </p>
                                </td>
                                <td class="text-center font-semibold" style="color: var(--text-dark)">{{ $item->quantity }}</td>
                                <td class="text-right whitespace-nowrap" style="color: var(--text-dark)">Rp {{ number_format($item->price_per_day, 0, ',', '.') }}</td>
                                <td class="text-center" style="color: var(--text-dark)">{{ $item->duration_days }}</td>
                                <td class="text-right font-bold whitespace-nowrap" style="color: var(--text-dark)">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                <td class="text-center">
                                    @if($item->is_returned)
                                    <span class="badge badge-green">Kembali</span>
                                    @else
                                    <span class="badge badge-blue">Dipinjam</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background: var(--bg-main)">
                                <td colspan="5" class="text-right font-semibold py-3 px-4" style="color: var(--text-soft)">Subtotal</td>
                                <td class="text-right font-bold py-3 px-4" style="color: var(--text-dark)">Rp {{ number_format($rental->subtotal, 0, ',', '.') }}</td>
                                <td></td>
                            </tr>
                            @if($rental->discount > 0)
                            <tr style="background: var(--bg-main)">
                                <td colspan="5" class="text-right text-sm py-1 px-4" style="color: var(--text-soft)">Diskon</td>
                                <td class="text-right text-sm py-1 px-4" style="color: #E74C3C">-Rp {{ number_format($rental->discount, 0, ',', '.') }}</td>
                                <td></td>
                            </tr>
                            @endif
                            @if($rental->late_fee > 0)
                            <tr style="background: #FFF1F0">
                                <td colspan="5" class="text-right text-sm py-1 px-4" style="color: #C0392B">Denda Keterlambatan</td>
                                <td class="text-right text-sm py-1 px-4 font-semibold" style="color: #C0392B">+Rp {{ number_format($rental->late_fee, 0, ',', '.') }}</td>
                                <td></td>
                            </tr>
                            @endif
                            <tr style="background: var(--bg-main); border-top: 2px solid var(--primary)">
                                <td colspan="5" class="text-right font-bold py-3 px-4" style="color: var(--text-dark)">TOTAL</td>
                                <td class="text-right py-3 px-4">
                                    <span class="text-lg font-bold font-playfair" style="color: var(--primary)">Rp {{ number_format($rental->total_amount, 0, ',', '.') }}</span>
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Mobile items list --}}
                <div class="sm:hidden divide-y" style="border-color: var(--border)">
                    @foreach($rental->items as $item)
                    <div class="p-4 flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                @if($item->is_returned)
                                <span class="badge badge-green text-[10px]">Kembali</span>
                                @else
                                <span class="badge badge-blue text-[10px]">Dipinjam</span>
                                @endif
                            </div>
                            <p class="font-medium text-sm" style="color: var(--text-dark)">{{ $item->product_name }}</p>
                            <p class="text-xs mt-0.5" style="color: var(--text-soft)">
                                {{ $item->product_size ? 'Uk: ' . $item->product_size : '' }}
                                {{ $item->product_color ? '· ' . $item->product_color : '' }}
                            </p>
                            <p class="text-xs mt-1" style="color: var(--text-soft)">
                                {{ $item->quantity }} × Rp {{ number_format($item->price_per_day, 0, ',', '.') }} × {{ $item->duration_days }} hari
                            </p>
                        </div>
                        <p class="font-bold text-sm flex-shrink-0" style="color: var(--text-dark)">
                            Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                        </p>
                    </div>
                    @endforeach

                    {{-- Mobile totals --}}
                    <div class="p-4 space-y-1.5" style="background: var(--bg-main)">
                        <div class="flex justify-between text-sm">
                            <span style="color: var(--text-soft)">Subtotal</span>
                            <span style="color: var(--text-dark)">Rp {{ number_format($rental->subtotal, 0, ',', '.') }}</span>
                        </div>
                        @if($rental->discount > 0)
                        <div class="flex justify-between text-sm">
                            <span style="color: var(--text-soft)">Diskon</span>
                            <span style="color: #E74C3C">-Rp {{ number_format($rental->discount, 0, ',', '.') }}</span>
                        </div>
                        @endif
                        @if($rental->late_fee > 0)
                        <div class="flex justify-between text-sm">
                            <span style="color: #C0392B">Denda Telat</span>
                            <span style="color: #C0392B">+Rp {{ number_format($rental->late_fee, 0, ',', '.') }}</span>
                        </div>
                        @endif
                        <div class="flex justify-between pt-2 border-t" style="border-color: var(--border)">
                            <span class="font-bold" style="color: var(--text-dark)">TOTAL</span>
                            <span class="font-bold font-playfair" style="color: var(--primary)">
                                Rp {{ number_format($rental->total_amount, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Payment History --}}
            @if($rental->payments->count() > 0)
            <div class="card overflow-hidden">
                <div class="p-4 sm:p-5 border-b" style="border-color: var(--border)">
                    <h3 class="font-playfair font-semibold text-base" style="color: var(--text-dark)">Riwayat Pembayaran</h3>
                </div>

                {{-- Desktop --}}
                <div class="hidden sm:block overflow-x-auto">
                    <table class="w-full elegant-table">
                        <thead>
                            <tr>
                                <th class="text-left">No. Pembayaran</th>
                                <th class="text-left">Metode</th>
                                <th class="text-left">Jenis</th>
                                <th class="text-left">Waktu</th>
                                <th class="text-right">Jumlah</th>
                                <th class="text-left">Diterima</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rental->payments as $payment)
                            <tr>
                                <td class="font-mono text-xs font-semibold" style="color: var(--primary)">{{ $payment->payment_number }}</td>
                                <td><span class="badge badge-blue">{{ $payment->method_label }}</span></td>
                                <td style="color: var(--text-soft)">{{ ucfirst(str_replace('_', ' ', $payment->type)) }}</td>
                                <td class="text-xs whitespace-nowrap" style="color: var(--text-soft)">{{ $payment->paid_at->format('d M Y H:i') }}</td>
                                <td class="text-right font-bold whitespace-nowrap" style="color: #15803D">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                <td class="text-xs" style="color: var(--text-soft)">{{ $payment->receivedBy->name }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background: var(--bg-main)">
                                <td colspan="4" class="text-right font-bold py-3 px-4" style="color: var(--text-soft)">Total Dibayar</td>
                                <td class="text-right py-3 px-4 font-bold" style="color: #15803D; font-size: 1rem">Rp {{ number_format($rental->paid_amount, 0, ',', '.') }}</td>
                                <td></td>
                            </tr>
                            @if($rental->remaining_amount > 0)
                            <tr style="background: #FFF1F0">
                                <td colspan="4" class="text-right font-bold py-2 px-4" style="color: #C0392B">Sisa Tagihan</td>
                                <td class="text-right py-2 px-4 font-bold" style="color: #C0392B">Rp {{ number_format($rental->remaining_amount, 0, ',', '.') }}</td>
                                <td></td>
                            </tr>
                            @endif
                        </tfoot>
                    </table>
                </div>

                {{-- Mobile payments --}}
                <div class="sm:hidden divide-y" style="border-color: var(--border)">
                    @foreach($rental->payments as $payment)
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-2 mb-1">
                            <span class="font-mono text-xs font-semibold" style="color: var(--primary)">{{ $payment->payment_number }}</span>
                            <span class="font-bold text-sm" style="color: #15803D">Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="badge badge-blue text-[10px]">{{ $payment->method_label }}</span>
                            <span class="text-xs" style="color: var(--text-soft)">{{ $payment->paid_at->format('d M Y H:i') }}</span>
                            <span class="text-xs" style="color: var(--text-soft)">· {{ $payment->receivedBy->name }}</span>
                        </div>
                    </div>
                    @endforeach
                    <div class="p-4" style="background: var(--bg-main)">
                        <div class="flex justify-between text-sm font-bold">
                            <span style="color: var(--text-soft)">Total Dibayar</span>
                            <span style="color: #15803D">Rp {{ number_format($rental->paid_amount, 0, ',', '.') }}</span>
                        </div>
                        @if($rental->remaining_amount > 0)
                        <div class="flex justify-between text-sm font-bold mt-1">
                            <span style="color: #C0392B">Sisa Tagihan</span>
                            <span style="color: #C0392B">Rp {{ number_format($rental->remaining_amount, 0, ',', '.') }}</span>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            @endif
        </div>

        {{-- ===== RIGHT COLUMN ===== --}}
        <div class="space-y-4 sm:space-y-5">

            {{-- Customer Card --}}
            <div class="card p-4 sm:p-5">
                <h3 class="font-playfair font-semibold text-sm mb-4" style="color: var(--text-dark)">Data Customer</h3>
                <div class="flex items-center gap-3 mb-4">
                    <img src="{{ $rental->customer->photo_url }}" alt="{{ $rental->customer->name }}"
                         class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl object-cover flex-shrink-0">
                    <div class="min-w-0">
                        <p class="font-semibold truncate" style="color: var(--text-dark)">{{ $rental->customer->name }}</p>
                        <p class="text-sm" style="color: var(--text-soft)">{{ $rental->customer->phone }}</p>
                        @if($rental->customer->is_blacklisted)
                        <span class="badge badge-red mt-1">Blacklist</span>
                        @endif
                    </div>
                </div>
                @if($rental->customer->address)
                <div class="mb-3">
                    <p class="text-xs" style="color: var(--text-soft)">Alamat</p>
                    <p class="text-sm mt-0.5" style="color: var(--text-dark)">{{ $rental->customer->address }}</p>
                </div>
                @endif
                <a href="{{ route('customers.show', $rental->customer) }}" class="btn-secondary w-full justify-center text-sm">
                    <i data-lucide="user" class="w-3.5 h-3.5"></i>
                    Lihat Profil Customer
                </a>
            </div>

            {{-- Guarantee --}}
            @if($rental->guarantees->count() > 0)
            <div class="card p-4 sm:p-5">
                <h3 class="font-playfair font-semibold text-sm mb-4" style="color: var(--text-dark)">Jaminan</h3>
                @foreach($rental->guarantees as $g)
                <div class="p-3 rounded-xl mb-3 last:mb-0" style="background: var(--bg-main)">
                    <div class="flex justify-between items-start mb-2">
                        <span class="badge badge-gold">{{ $g->type_label }}</span>
                        <span class="badge {{ match($g->status) { 'held' => 'badge-yellow', 'returned' => 'badge-green', 'forfeited' => 'badge-red', default => 'badge-gray' } }}">
                            {{ match($g->status) { 'held' => 'Ditahan', 'returned' => 'Dikembalikan', 'forfeited' => 'Disita', default => $g->status } }}
                        </span>
                    </div>
                    @if($g->id_number)
                    <p class="text-xs" style="color: var(--text-soft)">Nomor: <span class="font-semibold" style="color: var(--text-dark)">{{ $g->id_number }}</span></p>
                    @endif
                    @if($g->id_name)
                    <p class="text-xs mt-1" style="color: var(--text-soft)">Nama: <span class="font-semibold" style="color: var(--text-dark)">{{ $g->id_name }}</span></p>
                    @endif
                    @if($g->deposit_amount > 0)
                    <p class="text-xs mt-1" style="color: var(--text-soft)">Deposit: <span class="font-semibold" style="color: var(--text-dark)">Rp {{ number_format($g->deposit_amount, 0, ',', '.') }}</span></p>
                    @endif
                </div>
                @endforeach
            </div>
            @endif

            {{-- QR Code --}}
            @if($rental->qr_code)
            <div class="card p-4 sm:p-5 text-center">
                <h3 class="font-playfair font-semibold text-sm mb-3" style="color: var(--text-dark)">QR Code Transaksi</h3>
                <img src="{{ asset('storage/' . $rental->qr_code) }}" alt="QR"
                     class="w-32 h-32 sm:w-36 sm:h-36 mx-auto rounded-xl" style="border: 4px solid var(--secondary)">
                <p class="text-xs mt-2" style="color: var(--text-soft)">Scan untuk verifikasi atau pengembalian</p>
                <p class="font-mono text-xs font-bold mt-1" style="color: var(--primary)">{{ $rental->invoice_number }}</p>
                <a href="{{ route('rentals.qr.download', $rental) }}" class="btn-secondary w-full justify-center text-sm mt-3">
                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                    Download QR Code
                </a>
            </div>
            @endif
        </div>
    </div>

 {{-- ===== PAYMENT MODAL ===== --}}
<div x-show="showPaymentModal"
     x-cloak
     @click.self="closePayment()"
     @keydown.escape.window="closePayment()"
     class="fixed inset-0 z-50 flex items-start justify-center px-4 pt-16"
     style="background: rgba(0,0,0,0.6); backdrop-filter: blur(4px);"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0">

    <div class="modal-box w-full max-w-sm rounded-2xl"
         @click.stop
         style="max-height: 90vh; overflow-y: auto;"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95">

        {{-- Header --}}
        <div class="flex items-center justify-between p-4 border-b" style="border-color: var(--border)">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background: #FEF3C7">
                    <i data-lucide="credit-card" class="w-3.5 h-3.5" style="color: var(--primary)"></i>
                </div>
                <h3 class="font-playfair font-bold text-sm" style="color: var(--text-dark)">Input Pembayaran</h3>
            </div>
            <button @click="closePayment()"
                    class="w-7 h-7 rounded-lg flex items-center justify-center hover:bg-gray-100 transition-colors"
                    style="color: var(--text-soft)">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>

        <div class="p-4 space-y-3">

            {{-- Tagihan Card --}}
            <div class="rounded-xl p-3 relative overflow-hidden"
                 style="background: linear-gradient(135deg, var(--primary), #B8860B);">
                <div class="absolute top-0 right-0 w-16 h-16 rounded-full opacity-10"
                     style="background: white; transform: translate(30%,-30%)"></div>
                <p class="text-[10px] font-medium" style="color: rgba(255,255,255,0.75)">Sisa Tagihan</p>
                <p class="text-xl font-bold font-playfair" style="color: white">
                    Rp {{ number_format($rental->remaining_amount, 0, ',', '.') }}
                </p>
                <p class="text-[10px] mt-0.5" style="color: rgba(255,255,255,0.65)">
                    Total: Rp {{ number_format($rental->total_amount, 0, ',', '.') }}
                </p>
            </div>

            <form method="POST" action="{{ route('rentals.payment', $rental) }}" class="space-y-3">
                @csrf

                {{-- Jumlah Bayar --}}
                <div>
                    <label class="block text-xs font-semibold mb-1" style="color: var(--text-dark)">
                        Jumlah Bayar <span class="text-red-400">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold" style="color: var(--text-soft)">Rp</span>
                        <input type="number" name="amount" required min="1"
                               value="{{ $rental->remaining_amount }}"
                               class="form-input w-full pl-9 font-bold text-sm"
                               style="color: var(--primary); padding-top: 0.5rem; padding-bottom: 0.5rem;">
                    </div>
                </div>

                {{-- Metode Pembayaran --}}
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color: var(--text-dark)">Metode Pembayaran</label>
                    <div class="grid grid-cols-4 gap-1.5">
                        @foreach([
                            'cash'     => ['Tunai',    'banknote'],
                            'transfer' => ['Transfer', 'building-2'],
                            'qris'     => ['QRIS',     'qr-code'],
                            'other'    => ['Lainnya',  'more-horizontal'],
                        ] as $val => [$label, $icon])
                        <label class="flex flex-col items-center gap-1 p-2 rounded-xl border-2 cursor-pointer transition-all has-[:checked]:border-amber-400 has-[:checked]:bg-amber-50"
                               style="border-color: var(--border)">
                            <input type="radio" name="method" value="{{ $val }}" {{ $val === 'cash' ? 'checked' : '' }} class="sr-only">
                            <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background: var(--bg-main)">
                                <i data-lucide="{{ $icon }}" class="w-3.5 h-3.5" style="color: var(--primary)"></i>
                            </div>
                            <span class="text-[9px] font-semibold" style="color: var(--text-dark)">{{ $label }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>

                {{-- No. Referensi --}}
                <div>
                    <label class="block text-xs font-semibold mb-1" style="color: var(--text-dark)">
                        No. Referensi
                        <span class="font-normal" style="color: var(--text-soft)">(opsional)</span>
                    </label>
                    <input type="text" name="reference_number"
                           class="form-input w-full text-sm"
                           style="padding-top: 0.5rem; padding-bottom: 0.5rem;"
                           placeholder="No. transfer, kode QRIS...">
                </div>

                {{-- Actions --}}
                <div class="flex gap-2 pt-1">
                    <button type="button" @click="closePayment()"
                            class="btn-secondary flex-1 justify-center text-sm py-2.5">
                        Batal
                    </button>
                    <button type="submit"
                            class="btn-primary flex-1 justify-center text-sm py-2.5 font-semibold">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                        Konfirmasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


    {{-- ===== RETURN MODAL ===== --}}
    <div x-show="showReturnModal"
         x-cloak
         @click.self="closeReturn()"
         @keydown.escape.window="closeReturn()"
         class="fixed inset-0 z-50 flex items-center justify-center"
         style="background: rgba(0, 0, 0, 0.5); backdrop-filter: blur(2px);"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div class="modal-box w-full sm:max-w-lg mx-0 sm:mx-4 p-5 sm:p-6 rounded-t-2xl sm:rounded-2xl max-h-[90vh] overflow-y-auto"
             @click.stop
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95">

            <div class="w-10 h-1 rounded-full mx-auto mb-4 sm:hidden" style="background: var(--border)"></div>

            <div class="flex items-center justify-between mb-5">
                <h3 class="font-playfair font-semibold text-base" style="color: var(--text-dark)">Proses Pengembalian</h3>
                <button @click="closeReturn()" class="p-2 rounded-lg hover:bg-gray-100 transition-colors" style="color: var(--text-soft)">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="p-3 rounded-xl mb-4 flex items-center gap-2" style="background: #F0FDF4; border: 1px solid #BBF7D0">
                <i data-lucide="info" class="w-4 h-4 flex-shrink-0" style="color: #15803D"></i>
                <p class="text-xs" style="color: #15803D">Pastikan semua barang sudah benar-benar diterima kembali sebelum konfirmasi.</p>
            </div>

            <form method="POST" action="{{ route('rentals.return', $rental) }}">
                @csrf
                <div class="space-y-3 mb-4">
                    @foreach($rental->items as $item)
                    @if(!$item->is_returned)
                    <div class="p-3 sm:p-4 rounded-xl" style="background: var(--bg-main); border: 1px solid var(--border)">
                        <p class="font-semibold text-sm mb-3" style="color: var(--text-dark)">{{ $item->product_name }}</p>
                        <input type="hidden" name="items[{{ $loop->index }}][rental_item_id]" value="{{ $item->id }}">
                        <div class="grid grid-cols-3 gap-2 mb-2">
                            @foreach(['good' => ['Baik', 'badge-green'], 'damaged' => ['Rusak', 'badge-yellow'], 'lost' => ['Hilang', 'badge-red']] as $cond => [$label, $badge])
                            <label class="flex items-center justify-center gap-1.5 p-2 rounded-lg border cursor-pointer transition-all has-[:checked]:border-amber-400 has-[:checked]:bg-amber-50/50"
                                   style="border-color: var(--border)">
                                <input type="radio" name="items[{{ $loop->parent->index }}][condition]"
                                       value="{{ $cond }}" {{ $cond === 'good' ? 'checked' : '' }} class="sr-only">
                                <span class="badge {{ $badge }} text-[9px]">{{ $label }}</span>
                            </label>
                            @endforeach
                        </div>
                        <input type="text" name="items[{{ $loop->index }}][notes]"
                               class="form-input text-xs w-full" placeholder="Catatan kondisi barang...">
                    </div>
                    @endif
                    @endforeach
                </div>

                <div class="flex gap-3">
                    <button type="button" @click="closeReturn()" class="btn-secondary flex-1 justify-center">Batal</button>
                    <button type="submit" class="btn-primary flex-1 justify-center"
                            style="background: linear-gradient(135deg, #10B981, #059669); box-shadow: 0 2px 8px rgba(16,185,129,0.3)">
                        <i data-lucide="package-check" class="w-4 h-4"></i>
                        Konfirmasi
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function rentalDetail() {
    return {
        showPaymentModal: false,
        showReturnModal: false,

        // ── FIX: open/close dengan lock scroll body ──
        openPayment() {
            this.showPaymentModal = true;
            document.body.style.overflow = 'hidden';
        },
        closePayment() {
            this.showPaymentModal = false;
            document.body.style.overflow = '';
        },
        openReturn() {
            this.showReturnModal = true;
            document.body.style.overflow = 'hidden';
        },
        closeReturn() {
            this.showReturnModal = false;
            document.body.style.overflow = '';
        },
    }
}
</script>
@endpush