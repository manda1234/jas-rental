@extends('layouts.app')
@section('title', 'Dashboard Sales')
@section('page-title', 'Dashboard')
@section('subtitle', now()->isoFormat('dddd, D MMMM Y'))

@section('content')
<div class="space-y-5">

    {{-- Welcome --}}
    <div class="relative overflow-hidden rounded-2xl p-5"
         style="background: linear-gradient(135deg, #2B2520, #3D2E26);">
        <div class="absolute top-0 right-0 w-40 h-40 rounded-full opacity-10"
             style="background:#D6B98C; transform:translate(30%,-30%)"></div>
        <p class="text-sm" style="color:rgba(214,185,140,.7)">Halo,</p>
        <h2 class="font-playfair text-xl font-bold text-white mt-0.5">{{ auth()->user()->name }}</h2>
        <div class="flex items-center gap-2 mt-2">
            <span class="text-xs px-2.5 py-1 rounded-full font-semibold" style="background:rgba(16,185,129,.2);color:#10B981">SALES</span>
            <span class="text-xs" style="color:rgba(255,255,255,.5)">{{ auth()->user()->branch?->name }}</span>
        </div>
    </div>

    {{-- Stats Hari Ini --}}
    <div class="grid grid-cols-3 gap-4">
        <div class="stat-card text-center">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center mx-auto mb-3" style="background:#D6B98C20">
                <i data-lucide="calendar-plus" class="w-5 h-5" style="color:#D6B98C"></i>
            </div>
            <p class="text-3xl font-bold font-playfair" style="color:var(--text-dark)">{{ $stats['today_rentals'] }}</p>
            <p class="text-xs mt-1" style="color:var(--text-soft)">Sewa Hari Ini</p>
        </div>
        <div class="stat-card text-center">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center mx-auto mb-3" style="background:#10B98120">
                <i data-lucide="package-check" class="w-5 h-5" style="color:#10B981"></i>
            </div>
            <p class="text-3xl font-bold font-playfair" style="color:var(--text-dark)">{{ $stats['today_returns'] }}</p>
            <p class="text-xs mt-1" style="color:var(--text-soft)">Kembali Hari Ini</p>
        </div>
        <div class="stat-card text-center">
    <div class="w-10 h-10 rounded-xl flex items-center justify-center mx-auto mb-3" style="background:#F59E0B20">
        <i data-lucide="clock" class="w-5 h-5" style="color:#F59E0B"></i>
    </div>
    <p class="text-3xl font-bold font-playfair" style="color:{{ $stats['due_today_count'] > 0 ? '#C0392B' : 'var(--text-dark)' }}">
        {{ $stats['due_today_count'] }}
    </p>
    <p class="text-xs mt-1" style="color:var(--text-soft)">Harus Kembali</p>
</div>
    </div>

    {{-- Aksi Cepat - sesuai hak akses sales --}}
    <div class="card p-6">
        <h3 class="font-playfair font-semibold text-base mb-4" style="color:var(--text-dark)">Aksi Cepat</h3>
        <div class="grid grid-cols-2 gap-4">

            {{-- Buat Penyewaan Baru --}}
            <a href="{{ route('rentals.create') }}"
               class="group flex flex-col items-center gap-3 p-5 rounded-2xl border-2 transition-all hover:scale-[1.02] cursor-pointer"
               style="border-color:var(--primary); background:linear-gradient(135deg, #FFFDF9, #FFF8EE)">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center"
                     style="background:linear-gradient(135deg, #D6B98C, #C4A478)">
                    <i data-lucide="plus-circle" class="w-7 h-7" style="color:#1E1A16"></i>
                </div>
                <div class="text-center">
                    <p class="font-bold" style="color:var(--text-dark)">Buat Penyewaan</p>
                    <p class="text-xs mt-0.5" style="color:var(--text-soft)">Input transaksi baru</p>
                </div>
            </a>

            {{-- Scan QR / Pengembalian --}}
            <a href="{{ route('rentals.scan') }}"
               class="group flex flex-col items-center gap-3 p-5 rounded-2xl border-2 transition-all hover:scale-[1.02] cursor-pointer"
               style="border-color:#3B82F6; background:linear-gradient(135deg, #EFF6FF, #DBEAFE)">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center" style="background:#3B82F6">
                    <i data-lucide="scan-qr-code" class="w-7 h-7 text-white"></i>
                </div>
                <div class="text-center">
                    <p class="font-bold" style="color:var(--text-dark)">Scan QR / Kembali</p>
                    <p class="text-xs mt-0.5" style="color:var(--text-soft)">Proses pengembalian</p>
                </div>
            </a>

            {{-- Cari Customer --}}
            <a href="{{ route('customers.index') }}"
               class="group flex flex-col items-center gap-3 p-5 rounded-2xl border-2 transition-all hover:scale-[1.02] cursor-pointer"
               style="border-color:#10B981; background:linear-gradient(135deg, #F0FDF4, #DCFCE7)">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center" style="background:#10B981">
                    <i data-lucide="users" class="w-7 h-7 text-white"></i>
                </div>
                <div class="text-center">
                    <p class="font-bold" style="color:var(--text-dark)">Cari Customer</p>
                    <p class="text-xs mt-0.5" style="color:var(--text-soft)">Lihat / tambah customer</p>
                </div>
            </a>

            {{-- Tambah Customer Baru --}}
            <a href="{{ route('customers.create') }}"
               class="group flex flex-col items-center gap-3 p-5 rounded-2xl border-2 transition-all hover:scale-[1.02] cursor-pointer"
               style="border-color:#8B5CF6; background:linear-gradient(135deg, #F5F3FF, #EDE9FE)">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center" style="background:#8B5CF6">
                    <i data-lucide="user-plus" class="w-7 h-7 text-white"></i>
                </div>
                <div class="text-center">
                    <p class="font-bold" style="color:var(--text-dark)">Tambah Customer</p>
                    <p class="text-xs mt-0.5" style="color:var(--text-soft)">Daftarkan pelanggan baru</p>
                </div>
            </a>
        </div>
    </div>

    {{-- Barang Harus Kembali Hari Ini --}}
    @if($stats['due_today']->count() > 0)
    <div class="card overflow-hidden">
        <div class="p-4 border-b flex items-center gap-2" style="border-color:var(--border); background:#FFF8E7">
            <i data-lucide="alert-triangle" class="w-4 h-4" style="color:#B7791F"></i>
            <h3 class="font-semibold text-sm" style="color:#B7791F">Harus Kembali Hari Ini — {{ $stats['due_today']->count() }} Item</h3>
        </div>
        @foreach($stats['due_today'] as $r)
        <div class="flex items-center gap-3 p-4 border-b hover:bg-amber-50/30 transition-colors"
             style="border-color:var(--border)">
            <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0"
                 style="background: {{ $r->rental_status==='overdue' ? '#FFF1F0' : '#FFF8E7' }}">
                <i data-lucide="{{ $r->rental_status==='overdue' ? 'alert-circle' : 'clock' }}" class="w-5 h-5"
                   style="color: {{ $r->rental_status==='overdue' ? '#C0392B' : '#B7791F' }}"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-semibold text-sm" style="color:var(--text-dark)">{{ $r->customer->name }}</p>
                <p class="text-xs font-mono" style="color:var(--primary)">{{ $r->invoice_number }}</p>
                <div class="flex flex-wrap gap-1 mt-1">
                    @foreach($r->items->take(2) as $item)
                    <span class="text-[10px] px-1.5 py-0.5 rounded" style="background:var(--secondary);color:var(--text-soft)">{{ $item->product_name }}</span>
                    @endforeach
                </div>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('rentals.scan') }}" class="btn-primary py-1.5 px-3 text-xs">
                    <i data-lucide="scan-qr-code" class="w-3.5 h-3.5"></i>
                    Scan
                </a>
                <a href="{{ route('rentals.show', $r) }}" class="btn-secondary py-1.5 px-3 text-xs">
                    Detail
                </a>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- Transaksi Saya Hari Ini --}}
    <div class="card overflow-hidden">
        <div class="p-4 border-b" style="border-color:var(--border)">
            <h3 class="font-playfair font-semibold text-sm" style="color:var(--text-dark)">Transaksi Saya Hari Ini</h3>
        </div>
        @forelse($stats['my_transactions'] as $r)
        <a href="{{ route('rentals.show', $r) }}"
           class="flex items-center gap-3 p-3 border-b hover:bg-amber-50/30 transition-colors" style="border-color:var(--border)">
            <div class="flex-1 min-w-0">
                <p class="font-mono text-xs font-semibold" style="color:var(--primary)">{{ $r->invoice_number }}</p>
                <p class="text-sm font-medium" style="color:var(--text-dark)">{{ $r->customer->name }}</p>
            </div>
            <div class="text-right">
                <p class="font-semibold text-sm" style="color:var(--text-dark)">Rp {{ number_format($r->total_amount,0,',','.') }}</p>
                <span class="badge badge-{{ $r->status_badge_color }} text-[9px]">{{ $r->status_label }}</span>
            </div>
        </a>
        @empty
        <div class="py-10 text-center">
            <i data-lucide="inbox" class="w-8 h-8 mx-auto mb-2" style="color:var(--border)"></i>
            <p class="text-sm" style="color:var(--text-soft)">Belum ada transaksi hari ini</p>
            <a href="{{ route('rentals.create') }}" class="btn-primary mt-3 inline-flex">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Buat Penyewaan
            </a>
        </div>
        @endforelse
    </div>

    {{-- Info: Fitur yang TIDAK bisa diakses Sales --}}
    <div class="card p-4" style="background:var(--bg-main); border:1px dashed var(--border)">
        <p class="text-xs font-semibold mb-2" style="color:var(--text-soft)">
            <i data-lucide="info" class="w-3.5 h-3.5 inline mr-1"></i>
            Informasi Hak Akses Role Sales
        </p>
        <div class="flex flex-wrap gap-2">
            @foreach(['Kelola Produk', 'Laporan Keuangan', 'Blacklist Customer', 'Export Excel/PDF', 'Manajemen User', 'Kelola Cabang'] as $restricted)
            <span class="text-[10px] px-2 py-1 rounded-full flex items-center gap-1" style="background:#FFF1F0;color:#C0392B;border:1px solid #FECACA">
                <i data-lucide="lock" class="w-2.5 h-2.5"></i>
                {{ $restricted }}
            </span>
            @endforeach
        </div>
    </div>

</div>
@endsection