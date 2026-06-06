@extends('layouts.app')

@section('title', 'Manajemen Laundry')
@section('page-title', 'Laundry')
@section('subtitle', 'Kelola status laundry semua jas')

@section('content')
<div class="space-y-4">

    {{-- ===== STAT CARDS ===== --}}
    <div class="grid grid-cols-3 gap-3 sm:gap-4">
        <div class="card p-4 text-center">
            <p class="text-2xl sm:text-3xl font-bold font-playfair" style="color: #F59E0B">
                {{ $stats['menunggu_laundry'] }}
            </p>
            <p class="text-xs mt-1" style="color: var(--text-soft)">Menunggu</p>
        </div>
        <div class="card p-4 text-center">
            <p class="text-2xl sm:text-3xl font-bold font-playfair" style="color: #3B82F6">
                {{ $stats['dalam_laundry'] }}
            </p>
            <p class="text-xs mt-1" style="color: var(--text-soft)">Dalam Laundry</p>
        </div>
        <div class="card p-4 text-center">
            <p class="text-2xl sm:text-3xl font-bold font-playfair" style="color: #10B981">
                {{ $stats['siap_disewakan'] }}
            </p>
            <p class="text-xs mt-1" style="color: var(--text-soft)">Siap Disewakan</p>
        </div>
    </div>

    {{-- ===== TABS + ACTIONS ===== --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

        {{-- Status Tabs --}}
        <div class="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
            <div class="flex items-center gap-1 p-1 rounded-xl w-max" style="background: var(--secondary)">
                @foreach([
                    'semua'            => 'Semua',
                    'menunggu_laundry' => 'Menunggu',
                    'dalam_laundry'    => 'Dalam Laundry',
                    'siap_disewakan'   => 'Siap Disewakan',
                ] as $val => $label)
                <a href="{{ route('laundry.index', ['status' => $val === 'semua' ? null : $val]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-medium transition-all whitespace-nowrap {{ $status === $val ? 'shadow-sm' : '' }}"
                   style="{{ $status === $val ? 'background: #FFFFFF; color: var(--text-dark);' : 'color: var(--text-soft);' }}">
                    {{ $label }}
                </a>
                @endforeach
            </div>
        </div>

        {{-- Quick links --}}
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('laundry.menunggu') }}" class="btn-secondary text-sm">
                <i data-lucide="clock" class="w-4 h-4"></i>
                <span class="hidden sm:inline">Menunggu</span>
            </a>
            <a href="{{ route('laundry.dalam') }}" class="btn-secondary text-sm">
                <i data-lucide="washing-machine" class="w-4 h-4"></i>
                <span class="hidden sm:inline">Dalam Laundry</span>
            </a>
            <a href="{{ route('laundry.siap') }}" class="btn-secondary text-sm">
                <i data-lucide="check-circle" class="w-4 h-4"></i>
                <span class="hidden sm:inline">Siap Disewakan</span>
            </a>
            <a href="{{ route('laundry.riwayat') }}" class="btn-secondary text-sm">
                <i data-lucide="history" class="w-4 h-4"></i>
                <span class="hidden sm:inline">Riwayat</span>
            </a>
        </div>
    </div>

    {{-- ===== TABLE (desktop) ===== --}}
    <div class="card overflow-hidden hidden md:block">
        <div class="overflow-x-auto">
            <table class="w-full elegant-table">
                <thead>
                    <tr>
                        <th class="text-left w-10">#</th>
                        <th class="text-left">Produk</th>
                        <th class="text-left">Customer</th>
                        <th class="text-left">Transaksi</th>
                        <th class="text-left">Dikembalikan</th>
                        <th class="text-left">Mulai Laundry</th>
                        <th class="text-left">Selesai</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($laundries as $laundry)
                    <tr>
                        <td class="text-xs" style="color: var(--text-soft)">{{ $laundries->firstItem() + $loop->index }}</td>
                        <td>
                            <p class="font-medium text-sm" style="color: var(--text-dark)">
                                {{ $laundry->produk?->name ?? '-' }}
                            </p>
                            <p class="text-xs mt-0.5" style="color: var(--text-soft)">
                                {{ $laundry->produk?->size ?? '' }}
                                {{ $laundry->produk?->color ? '· ' . $laundry->produk->color : '' }}
                            </p>
                        </td>
                        <td>
                            <p class="text-sm font-medium" style="color: var(--text-dark)">
                                {{ $laundry->transaksi?->customer?->name ?? '-' }}
                            </p>
                            <p class="text-xs" style="color: var(--text-soft)">
                                {{ $laundry->transaksi?->customer?->phone ?? '' }}
                            </p>
                        </td>
                        <td>
                            <a href="{{ route('rentals.show', $laundry->transaksi_id) }}"
                               class="font-mono text-xs font-semibold hover:underline" style="color: #D6B98C">
                                {{ $laundry->transaksi?->invoice_number ?? '#' . $laundry->transaksi_id }}
                            </a>
                        </td>
                        <td class="text-sm whitespace-nowrap" style="color: var(--text-dark)">
                            {{ $laundry->dikembalikan_at ? $laundry->dikembalikan_at->format('d M Y') : '-' }}
                        </td>
                        <td class="text-sm whitespace-nowrap" style="color: var(--text-dark)">
                            {{ $laundry->mulai_laundry_at ? $laundry->mulai_laundry_at->format('d M Y') : '-' }}
                        </td>
                        <td class="text-sm whitespace-nowrap" style="color: var(--text-dark)">
                            {{ $laundry->selesai_laundry_at ? $laundry->selesai_laundry_at->format('d M Y') : '-' }}
                        </td>
                        <td class="text-center">
                            @php
                                $badgeClass = match($laundry->status) {
                                    'menunggu_laundry' => 'badge-yellow',
                                    'dalam_laundry'    => 'badge-blue',
                                    'siap_disewakan'   => 'badge-green',
                                    default            => 'badge-gray',
                                };
                                $badgeLabel = match($laundry->status) {
                                    'menunggu_laundry' => 'Menunggu',
                                    'dalam_laundry'    => 'Dalam Laundry',
                                    'siap_disewakan'   => 'Siap Disewakan',
                                    default            => $laundry->status,
                                };
                            @endphp
                            <span class="badge {{ $badgeClass }}">{{ $badgeLabel }}</span>
                        </td>
                        <td>
                            <div class="flex items-center justify-center gap-1">
                                <a href="{{ route('laundry.show', $laundry) }}"
                                   class="p-1.5 rounded-lg hover:bg-gray-100 transition-colors" title="Detail"
                                   style="color: var(--text-soft)">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                </a>
                                @if($laundry->status === 'menunggu_laundry')
                                <form method="POST" action="{{ route('laundry.mulai', $laundry) }}">
                                    @csrf
                                    <button type="submit" title="Mulai Laundry"
                                            class="p-1.5 rounded-lg hover:bg-blue-50 transition-colors"
                                            style="color: #3B82F6">
                                        <i data-lucide="play" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                                @elseif($laundry->status === 'dalam_laundry')
                                <form method="POST" action="{{ route('laundry.selesai', $laundry) }}">
                                    @csrf
                                    <button type="submit" title="Selesai Laundry"
                                            class="p-1.5 rounded-lg hover:bg-green-50 transition-colors"
                                            style="color: #10B981">
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="py-16 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <div class="w-16 h-16 rounded-2xl flex items-center justify-center" style="background: var(--secondary)">
                                    <i data-lucide="washing-machine" class="w-8 h-8" style="color: var(--primary)"></i>
                                </div>
                                <p class="font-medium" style="color: var(--text-dark)">Tidak ada data laundry</p>
                                <p class="text-sm" style="color: var(--text-soft)">
                                    {{ $status !== 'semua' ? 'Tidak ada item dengan status ini' : 'Belum ada item laundry' }}
                                </p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($laundries->hasPages())
        <div class="px-6 py-4 border-t" style="border-color: var(--border)">
            {{ $laundries->links('components.pagination') }}
        </div>
        @endif
    </div>

    {{-- ===== MOBILE CARD LIST ===== --}}
    <div class="md:hidden space-y-3">
        @forelse($laundries as $laundry)
        @php
            $badgeClass = match($laundry->status) {
                'menunggu_laundry' => 'badge-yellow',
                'dalam_laundry'    => 'badge-blue',
                'siap_disewakan'   => 'badge-green',
                default            => 'badge-gray',
            };
            $badgeLabel = match($laundry->status) {
                'menunggu_laundry' => 'Menunggu',
                'dalam_laundry'    => 'Dalam Laundry',
                'siap_disewakan'   => 'Siap Disewakan',
                default            => $laundry->status,
            };
        @endphp
        <div class="card p-4">
            {{-- Header --}}
            <div class="flex items-start justify-between gap-2 mb-3">
                <div class="min-w-0">
                    <p class="font-semibold text-sm truncate" style="color: var(--text-dark)">
                        {{ $laundry->produk?->name ?? '-' }}
                    </p>
                    <p class="text-xs mt-0.5" style="color: var(--text-soft)">
                        {{ $laundry->produk?->size ?? '' }}
                        {{ $laundry->produk?->color ? '· ' . $laundry->produk->color : '' }}
                    </p>
                </div>
                <span class="badge {{ $badgeClass }} flex-shrink-0">{{ $badgeLabel }}</span>
            </div>

            {{-- Customer & Invoice --}}
            <div class="flex items-center justify-between gap-2 mb-3 pb-3" style="border-bottom: 1px solid var(--border)">
                <div>
                    <p class="text-sm font-medium" style="color: var(--text-dark)">
                        {{ $laundry->transaksi?->customer?->name ?? '-' }}
                    </p>
                    <p class="text-xs" style="color: var(--text-soft)">
                        {{ $laundry->transaksi?->customer?->phone ?? '' }}
                    </p>
                </div>
                <a href="{{ route('rentals.show', $laundry->transaksi_id) }}"
                   class="font-mono text-xs font-semibold hover:underline flex-shrink-0" style="color: #D6B98C">
                    {{ $laundry->transaksi?->invoice_number ?? '#' . $laundry->transaksi_id }}
                </a>
            </div>

            {{-- Dates --}}
            <div class="grid grid-cols-3 gap-2 mb-3 text-center">
                <div>
                    <p class="text-[10px]" style="color: var(--text-soft)">Dikembalikan</p>
                    <p class="text-xs font-medium mt-0.5" style="color: var(--text-dark)">
                        {{ $laundry->dikembalikan_at ? $laundry->dikembalikan_at->format('d M') : '-' }}
                    </p>
                </div>
                <div>
                    <p class="text-[10px]" style="color: var(--text-soft)">Mulai Laundry</p>
                    <p class="text-xs font-medium mt-0.5" style="color: var(--text-dark)">
                        {{ $laundry->mulai_laundry_at ? $laundry->mulai_laundry_at->format('d M') : '-' }}
                    </p>
                </div>
                <div>
                    <p class="text-[10px]" style="color: var(--text-soft)">Selesai</p>
                    <p class="text-xs font-medium mt-0.5" style="color: var(--text-dark)">
                        {{ $laundry->selesai_laundry_at ? $laundry->selesai_laundry_at->format('d M') : '-' }}
                    </p>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-2">
                <a href="{{ route('laundry.show', $laundry) }}" class="btn-secondary flex-1 justify-center text-xs py-1.5">
                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                    Detail
                </a>
                @if($laundry->status === 'menunggu_laundry')
                <form method="POST" action="{{ route('laundry.mulai', $laundry) }}" class="flex-1">
                    @csrf
                    <button type="submit" class="btn-secondary w-full justify-center text-xs py-1.5" style="color: #3B82F6; border-color: #3B82F6">
                        <i data-lucide="play" class="w-3.5 h-3.5"></i>
                        Mulai
                    </button>
                </form>
                @elseif($laundry->status === 'dalam_laundry')
                <form method="POST" action="{{ route('laundry.selesai', $laundry) }}" class="flex-1">
                    @csrf
                    <button type="submit" class="btn-secondary w-full justify-center text-xs py-1.5" style="color: #10B981; border-color: #10B981">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        Selesai
                    </button>
                </form>
                @endif
            </div>
        </div>
        @empty
        <div class="card p-12 text-center">
            <div class="flex flex-col items-center gap-3">
                <div class="w-16 h-16 rounded-2xl flex items-center justify-center" style="background: var(--secondary)">
                    <i data-lucide="washing-machine" class="w-8 h-8" style="color: var(--primary)"></i>
                </div>
                <p class="font-medium" style="color: var(--text-dark)">Tidak ada data laundry</p>
                <p class="text-sm" style="color: var(--text-soft)">
                    {{ $status !== 'semua' ? 'Tidak ada item dengan status ini' : 'Belum ada item laundry' }}
                </p>
            </div>
        </div>
        @endforelse

        @if($laundries->hasPages())
        <div class="pt-2">
            {{ $laundries->links('components.pagination') }}
        </div>
        @endif
    </div>

</div>
@endsection
