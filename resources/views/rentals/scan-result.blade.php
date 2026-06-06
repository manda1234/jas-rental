@extends('layouts.app')

@section('title', 'Hasil Scan - ' . $rental->invoice_number)
@section('page-title', 'Hasil Scan QR')
@section('subtitle', $rental->invoice_number)

@section('content')
<div class="max-w-3xl mx-auto space-y-5" id="scan-result-content">

    {{-- ─── BACK & ACTIONS ─────────────────────────────────────────── --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('rentals.scan') }}" class="btn-secondary">
            <i data-lucide="scan-qr-code" class="w-4 h-4"></i>
            Scan Lagi
        </a>
        <a href="{{ route('rentals.show', $rental) }}" class="btn-secondary">
            <i data-lucide="external-link" class="w-4 h-4"></i>
            Detail Lengkap
        </a>
    </div>

    {{-- ─── STATUS CARD ─────────────────────────────────────────────── --}}
    <div class="card p-6">
        <div class="flex items-start justify-between mb-6">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider" style="color: #D6B98C">Invoice</p>
                <h2 class="font-playfair font-bold text-2xl mt-1" style="color: var(--text-dark)">
                    {{ $rental->invoice_number }}
                </h2>
            </div>
            <div class="flex flex-col gap-2 items-end">
                <span class="badge badge-{{ $rental->status_badge_color }} text-sm px-4 py-1.5">
                    {{ $rental->status_label }}
                </span>
                <span class="badge {{ match($rental->payment_status) {
                    'paid'    => 'badge-green',
                    'partial' => 'badge-yellow',
                    default   => 'badge-red'
                } }}">
                    {{ $rental->payment_status_label }}
                </span>
            </div>
        </div>

        {{-- Alert terlambat --}}
        @if($rental->rental_status === 'overdue')
        <div class="flex items-center gap-3 p-4 rounded-xl mb-5"
             style="background: #FFF1F0; border: 1px solid #FECACA">
            <i data-lucide="alert-triangle" class="w-5 h-5" style="color: #C0392B"></i>
            <div>
                <p class="font-semibold text-sm" style="color: #C0392B">
                    Penyewaan Terlambat {{ $feeData['late_days'] }} Hari!
                </p>
                <p class="text-xs" style="color: #E74C3C">
                    Jatuh tempo: {{ $rental->return_due_date->format('d M Y') }}
                </p>
            </div>
        </div>
        @endif

        <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
            <div class="p-4 rounded-xl" style="background: var(--bg-main)">
                <p class="text-xs" style="color: var(--text-soft)">Customer</p>
                <p class="font-bold mt-1" style="color: var(--text-dark)">{{ $rental->customer->name }}</p>
                <p class="text-sm" style="color: var(--text-soft)">{{ $rental->customer->phone }}</p>
            </div>
            <div class="p-4 rounded-xl" style="background: var(--bg-main)">
                <p class="text-xs" style="color: var(--text-soft)">Tanggal Sewa</p>
                <p class="font-bold mt-1" style="color: var(--text-dark)">
                    {{ $rental->rental_date->format('d M Y') }}
                </p>
                <p class="text-xs mt-0.5" style="color: var(--text-soft)">
                    {{ $rental->duration_days }} hari (paket)
                </p>
            </div>
            <div class="p-4 rounded-xl"
                 style="background: {{ $rental->rental_status === 'overdue' ? '#FFF1F0' : 'var(--bg-main)' }}">
                <p class="text-xs" style="color: var(--text-soft)">Jatuh Tempo</p>
                <p class="font-bold mt-1 {{ $rental->rental_status === 'overdue' ? 'text-red-500' : '' }}"
                   style="{{ $rental->rental_status !== 'overdue' ? 'color: var(--text-dark)' : '' }}">
                    {{ $rental->return_due_date->format('d M Y') }}
                </p>
            </div>
        </div>
    </div>

    {{-- ─── BARANG DISEWA ───────────────────────────────────────────── --}}
    <div class="card p-6">
        <h3 class="font-playfair font-semibold text-base mb-4" style="color: var(--text-dark)">
            Barang Disewa
        </h3>
        <div class="space-y-3">
            @foreach($rental->items as $item)
            <div class="flex items-center justify-between p-4 rounded-xl"
                 style="background: var(--bg-main); border: 1px solid var(--border)">
                <div class="flex items-center gap-3">
                    @if($item->product && $item->product->photo)
                    <img src="{{ asset('storage/' . $item->product->photo) }}"
                         class="w-12 h-12 rounded-xl object-cover">
                    @else
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center"
                         style="background: var(--secondary)">
                        <i data-lucide="shirt" class="w-6 h-6" style="color: var(--primary)"></i>
                    </div>
                    @endif
                    <div>
                        <p class="font-semibold" style="color: var(--text-dark)">{{ $item->product_name }}</p>
                        <p class="text-sm" style="color: var(--text-soft)">
                            Uk: {{ $item->product_size ?? '-' }} | Qty: {{ $item->quantity }}
                        </p>
                    </div>
                </div>
                <div class="text-right">
                    {{-- Tampilkan harga paket (bukan × hari) --}}
                    <p class="font-bold" style="color: var(--text-dark)">
                        Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                    </p>
                    @if($item->is_returned)
                    <span class="badge badge-green mt-1">Sudah Kembali</span>
                    @else
                    <span class="badge badge-yellow mt-1">Belum Kembali</span>
                    @endif
                </div>
            </div>
            @endforeach
        </div>

        {{-- Total --}}
        <div class="mt-4 pt-4 border-t flex justify-between items-center"
             style="border-color: var(--border)">
            <span class="font-bold" style="color: var(--text-dark)">Total Sewa</span>
            <span class="text-xl font-bold font-playfair" style="color: var(--primary)">
                Rp {{ number_format($rental->total_amount, 0, ',', '.') }}
            </span>
        </div>
    </div>

    {{-- ─── JAMINAN ─────────────────────────────────────────────────── --}}
    @if($rental->guarantees->count() > 0)
    <div class="card p-6">
        <h3 class="font-playfair font-semibold text-base mb-4" style="color: var(--text-dark)">Jaminan</h3>
        @foreach($rental->guarantees as $g)
        <div class="flex items-center justify-between p-3 rounded-xl" style="background: var(--bg-main)">
            <div>
                <p class="font-semibold text-sm" style="color: var(--text-dark)">{{ $g->type_label }}</p>
                @if($g->id_number)
                <p class="text-xs mt-0.5" style="color: var(--text-soft)">
                    {{ $g->id_number }} — {{ $g->id_name }}
                </p>
                @endif
                @if($g->deposit_amount > 0)
                <p class="text-xs mt-0.5" style="color: var(--text-soft)">
                    Deposit: Rp {{ number_format($g->deposit_amount, 0, ',', '.') }}
                </p>
                @endif
            </div>
            <span class="badge {{ match($g->status) {
                'held'      => 'badge-yellow',
                'returned'  => 'badge-green',
                'forfeited' => 'badge-red',
                default     => 'badge-gray'
            } }}">
                {{ match($g->status) {
                    'held'      => 'Ditahan',
                    'returned'  => 'Dikembalikan',
                    'forfeited' => 'Disita',
                    default     => $g->status
                } }}
            </span>
        </div>
        @endforeach
    </div>
    @endif

    {{-- ─── DENDA (tampil jika terlambat & belum dikembalikan) ────────── --}}
    @if(in_array($rental->rental_status, ['active', 'overdue']) && $feeData['late_days'] > 0)
    <div class="card p-6" style="border: 1px solid #FECACA">
        <h3 class="font-playfair font-semibold text-base mb-4" style="color: #C0392B">
            ⚠️ Estimasi Denda Keterlambatan
        </h3>
        <div class="space-y-2 text-sm">
            <div class="flex justify-between">
                <span style="color: var(--text-soft)">Terlambat</span>
                <span class="font-semibold" style="color: #C0392B">{{ $feeData['late_days'] }} hari</span>
            </div>
            <div class="flex justify-between">
                <span style="color: var(--text-soft)">Denda per hari</span>
                <span style="color: var(--text-dark)">Rp 10.000</span>
            </div>
            <div class="flex justify-between font-bold pt-2 border-t" style="border-color: #FECACA">
                <span style="color: var(--text-dark)">Total Denda</span>
                <span style="color: #C0392B">
                    Rp {{ number_format($feeData['late_fee'], 0, ',', '.') }}
                </span>
            </div>
        </div>
    </div>
    @endif

    {{-- ─── FORM PENGEMBALIAN ──────────────────────────────────────────── --}}
    @if(in_array($rental->rental_status, ['active', 'overdue']) && $rental->payment_status === 'paid')
    <div class="card p-6">
        <h3 class="font-playfair font-semibold text-base mb-5" style="color: var(--text-dark)">
            Form Pengembalian
        </h3>

        @if(session('error'))
        <div class="p-4 rounded-xl mb-4" style="background: #FFF1F0; border: 1px solid #FECACA">
            <p class="text-sm font-semibold" style="color: #C0392B">{{ session('error') }}</p>
        </div>
        @endif

        <form method="POST" action="{{ route('rentals.return', $rental) }}">
            @csrf

            {{-- Kondisi Barang --}}
            <div class="mb-4">
                <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">
                    Kondisi Barang <span class="text-red-400">*</span>
                </label>
                <select name="condition" required class="form-input w-full">
                    <option value="">— Pilih Kondisi Barang —</option>
                    <option value="baik"         {{ old('condition') === 'baik'         ? 'selected' : '' }}>
                        ✅ Baik
                    </option>
                    <option value="kurang_baik"  {{ old('condition') === 'kurang_baik'  ? 'selected' : '' }}>
                        🟡 Kurang Baik
                    </option>
                    <option value="rusak_ringan" {{ old('condition') === 'rusak_ringan' ? 'selected' : '' }}>
                        🟠 Rusak Ringan
                    </option>
                    <option value="rusak_berat"  {{ old('condition') === 'rusak_berat'  ? 'selected' : '' }}>
                        🔴 Rusak Berat
                    </option>
                </select>
                @error('condition')
                <p class="text-xs mt-1" style="color: #E74C3C">{{ $message }}</p>
                @enderror
            </div>

            {{-- Catatan Pengembalian --}}
            <div class="mb-6">
                <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">
                    Catatan Pengembalian
                </label>
                <textarea name="return_notes" rows="3"
                          class="form-input w-full resize-none"
                          placeholder="Contoh: Dikembalikan dalam keadaan baik. / Terdapat noda kecil pada bagian lengan.">{{ old('return_notes') }}</textarea>
                @error('return_notes')
                <p class="text-xs mt-1" style="color: #E74C3C">{{ $message }}</p>
                @enderror
            </div>

            {{-- Info denda jika ada --}}
            @if($feeData['late_days'] > 0)
            <div class="p-4 rounded-xl mb-5" style="background: #FFF8E7; border: 1px solid #F6E4B0">
                <p class="text-sm font-semibold" style="color: #B7791F">
                    ⚠️ Akan dikenakan denda
                    Rp {{ number_format($feeData['late_fee'], 0, ',', '.') }}
                    ({{ $feeData['late_days'] }} hari × Rp 10.000)
                </p>
            </div>
            @endif

            {{-- Tombol --}}
            <button type="submit"
                    onclick="return confirm('Konfirmasi pengembalian barang dari {{ $rental->customer->name }}?')"
                    class="w-full py-4 rounded-xl font-bold text-white text-base transition-all hover:scale-105 flex items-center justify-center gap-3"
                    style="background: linear-gradient(135deg, #10B981, #059669);
                           box-shadow: 0 4px 20px rgba(16,185,129,0.4)">
                <i data-lucide="package-check" class="w-6 h-6"></i>
                Konfirmasi Barang Sudah Dikembalikan
            </button>
        </form>
    </div>

    {{-- Belum lunas --}}
    @elseif($rental->payment_status !== 'paid')
    <div class="p-4 rounded-xl text-center" style="background: #FFF8E7; border: 1px solid #F6E4B0">
        <p class="font-semibold text-sm" style="color: #B7791F">
            ⚠️ Belum Lunas — Selesaikan Pembayaran Dulu
        </p>
    </div>
    @endif

    {{-- ─── SUDAH DIKEMBALIKAN ─────────────────────────────────────────── --}}
    @if($rental->rental_status === 'returned')
    <div class="card p-6">
        <div class="flex items-center gap-2 mb-5">
            <i data-lucide="check-circle-2" class="w-5 h-5" style="color: #15803D"></i>
            <h3 class="font-playfair font-semibold text-base" style="color: #15803D">
                Penyewaan Selesai & Dikembalikan
            </h3>
        </div>

        @if($rental->returnRecord)
        @php $ret = $rental->returnRecord; @endphp
        <div class="space-y-3 text-sm">
            <div class="flex justify-between items-center p-3 rounded-xl"
                 style="background: var(--bg-main)">
                <span style="color: var(--text-soft)">Tanggal Kembali</span>
                <span class="font-semibold" style="color: var(--text-dark)">
                    {{ $ret->returned_at->format('d M Y') }}
                </span>
            </div>
            <div class="flex justify-between items-center p-3 rounded-xl"
                 style="background: var(--bg-main)">
                <span style="color: var(--text-soft)">Kondisi Barang</span>
                <span class="badge badge-{{ $ret->condition_badge_color }}">
                    {{ $ret->condition_label }}
                </span>
            </div>
            @if($ret->late_days > 0)
            <div class="flex justify-between items-center p-3 rounded-xl"
                 style="background: #FFF1F0">
                <span style="color: var(--text-soft)">Denda Keterlambatan</span>
                <span class="font-semibold" style="color: #C0392B">
                    Rp {{ number_format($ret->late_fee, 0, ',', '.') }}
                    ({{ $ret->late_days }} hari)
                </span>
            </div>
            @else
            <div class="flex justify-between items-center p-3 rounded-xl"
                 style="background: #F0FDF4">
                <span style="color: var(--text-soft)">Keterlambatan</span>
                <span class="font-semibold" style="color: #15803D">Tepat Waktu ✓</span>
            </div>
            @endif
            @if($ret->return_notes)
            <div class="p-3 rounded-xl" style="background: var(--bg-main)">
                <p class="text-xs mb-1" style="color: var(--text-soft)">Catatan Pengembalian</p>
                <p style="color: var(--text-dark)">{{ $ret->return_notes }}</p>
            </div>
            @endif
        </div>
        @endif
    </div>
    @endif

    {{-- Flash success --}}
    @if(session('success'))
    <div class="p-4 rounded-xl flex items-center gap-3"
         style="background: #F0FDF4; border: 1px solid #BBF7D0">
        <i data-lucide="check-circle-2" class="w-5 h-5" style="color: #15803D"></i>
        <p class="font-semibold text-sm" style="color: #15803D">{{ session('success') }}</p>
    </div>
    @endif

</div>
@endsection