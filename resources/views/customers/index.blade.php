@extends('layouts.app')

@section('title', 'Data Customer')
@section('page-title', 'Data Customer')
@section('subtitle', 'Kelola semua data pelanggan')

@section('content')
<div class="space-y-5">

    {{-- Header Actions --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('customers.create') }}" class="btn-primary">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span class="hidden sm:inline">Tambah Customer</span>
                <span class="sm:hidden">Tambah</span>
            </a>
            <a href="{{ route('customers.export') }}" class="btn-secondary">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span class="hidden sm:inline">Export Excel</span>
                <span class="sm:hidden">Export</span>
            </a>
        </div>
        {{-- Total count badge --}}
        <span class="text-sm px-3 py-1.5 rounded-lg font-medium"
              style="background: var(--secondary); color: var(--primary)">
            {{ $customers->total() }} Customer
        </span>
    </div>

    {{-- Search & Filter --}}
    <div class="card p-4">
        <form method="GET" action="{{ route('customers.index') }}">
            <div class="flex flex-col sm:flex-row gap-3">
                {{-- Search Input --}}
                <div class="flex-1">
                    <div class="relative">
                        <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4" style="color: var(--text-soft)"></i>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="Cari nama, nomor HP, email..."
                               class="form-input pl-9 w-full">
                    </div>
                </div>
                {{-- Status Filter --}}
                <div class="sm:w-36">
                    <select name="blacklisted" class="form-input w-full">
                        <option value="">Semua Status</option>
                        <option value="0" {{ request('blacklisted') === '0' ? 'selected' : '' }}>Normal</option>
                        <option value="1" {{ request('blacklisted') === '1' ? 'selected' : '' }}>Blacklist</option>
                    </select>
                </div>
                {{-- Buttons --}}
                <div class="flex gap-2">
                    <button type="submit" class="btn-primary flex-1 sm:flex-none">
                        <i data-lucide="filter" class="w-4 h-4"></i>
                        Filter
                    </button>
                    @if(request()->hasAny(['search','blacklisted']))
                    <a href="{{ route('customers.index') }}" class="btn-secondary">
                        <i data-lucide="x" class="w-4 h-4"></i>
                        <span class="hidden sm:inline">Reset</span>
                    </a>
                    @endif
                </div>
            </div>

            {{-- Active Filters --}}
            @if(request()->hasAny(['search','blacklisted']))
            <div class="flex flex-wrap gap-2 mt-3 pt-3 border-t" style="border-color: var(--border)">
                <span class="text-xs" style="color: var(--text-soft)">Filter aktif:</span>
                @if(request('search'))
                <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-md"
                      style="background: var(--secondary); color: var(--primary)">
                    <i data-lucide="search" class="w-3 h-3"></i>
                    "{{ request('search') }}"
                </span>
                @endif
                @if(request('blacklisted') !== null && request('blacklisted') !== '')
                <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-md"
                      style="background: var(--secondary); color: var(--primary)">
                    <i data-lucide="shield" class="w-3 h-3"></i>
                    {{ request('blacklisted') === '1' ? 'Blacklist' : 'Normal' }}
                </span>
                @endif
            </div>
            @endif
        </form>
    </div>

    {{-- ============================================================
         MOBILE VIEW: Card Layout (tampil di bawah sm)
         ============================================================ --}}
    <div class="block sm:hidden space-y-3">
        @forelse($customers as $customer)
        <div class="card p-4">
            <div class="flex items-start gap-3">
                {{-- Avatar --}}
                <img src="{{ $customer->photo_url }}" alt="{{ $customer->name }}"
                     class="w-12 h-12 rounded-xl object-cover ring-2 ring-amber-100 flex-shrink-0">

                {{-- Info Utama --}}
                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold truncate" style="color: var(--text-dark)">{{ $customer->name }}</p>
                            <p class="text-xs mt-0.5" style="color: var(--text-soft)">{{ $customer->phone }}</p>
                        </div>
                        {{-- Status Badge --}}
                        @if($customer->is_blacklisted)
                        <span class="badge badge-red flex-shrink-0">Blacklist</span>
                        @else
                        <span class="badge badge-green flex-shrink-0">Normal</span>
                        @endif
                    </div>

                    {{-- Email & Address --}}
                    @if($customer->email)
                    <p class="text-xs mt-1 truncate" style="color: var(--text-soft)">
                        <i data-lucide="mail" class="w-3 h-3 inline mr-1"></i>{{ $customer->email }}
                    </p>
                    @endif
                    @if($customer->address)
                    <p class="text-xs mt-0.5 truncate" style="color: var(--text-soft)">
                        <i data-lucide="map-pin" class="w-3 h-3 inline mr-1"></i>{{ $customer->address }}
                    </p>
                    @endif
                </div>
            </div>

            {{-- Ukuran & Stats --}}
            <div class="mt-3 pt-3 border-t" style="border-color: var(--border)">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    {{-- Ukuran --}}
                    <div class="flex flex-wrap gap-1">
                        @if($customer->suit_size)
                        <span class="badge badge-gold text-[10px]">Jas: {{ $customer->suit_size }}</span>
                        @endif
                        @if($customer->shirt_size)
                        <span class="badge badge-gray text-[10px]">Kemeja: {{ $customer->shirt_size }}</span>
                        @endif
                        @if($customer->trouser_size)
                        <span class="badge badge-gray text-[10px]">Celana: {{ $customer->trouser_size }}</span>
                        @endif
                        @if(!$customer->suit_size && !$customer->shirt_size && !$customer->trouser_size)
                        <span class="text-xs" style="color: var(--text-soft)">Ukuran belum diisi</span>
                        @endif
                    </div>
                    {{-- Transaksi --}}
                    <span class="text-xs font-medium" style="color: var(--text-soft)">
                        <span class="font-bold text-sm" style="color: var(--text-dark)">{{ $customer->rentals_count ?? $customer->rentals->count() }}</span>
                        transaksi
                    </span>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="mt-3 grid grid-cols-3 gap-2">
                <a href="{{ route('customers.show', $customer) }}"
                   class="flex items-center justify-center gap-1.5 py-2 rounded-lg text-xs font-medium transition-colors"
                   style="background: var(--secondary); color: var(--primary)">
                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                    Detail
                </a>
                <a href="{{ route('customers.edit', $customer) }}"
                   class="flex items-center justify-center gap-1.5 py-2 rounded-lg text-xs font-medium transition-colors"
                   style="background: var(--secondary); color: var(--text-dark)">
                    <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                    Edit
                </a>
                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', str_starts_with($customer->phone, '0') ? '62'.substr($customer->phone,1) : $customer->phone) }}"
                   target="_blank"
                   class="flex items-center justify-center gap-1.5 py-2 rounded-lg text-xs font-medium transition-colors"
                   style="background: #e8fdf0; color: #25D366">
                    <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                    WA
                </a>
            </div>
        </div>
        @empty
        <div class="card p-12 text-center">
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-3" style="background: var(--secondary)">
                <i data-lucide="users" class="w-8 h-8" style="color: var(--primary)"></i>
            </div>
            <p class="font-medium mb-3" style="color: var(--text-dark)">Belum ada data customer</p>
            <a href="{{ route('customers.create') }}" class="btn-primary">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                Tambah Customer
            </a>
        </div>
        @endforelse
    </div>

    {{-- ============================================================
         DESKTOP VIEW: Table Layout (tampil di sm ke atas)
         ============================================================ --}}
    <div class="hidden sm:block card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full elegant-table">
                <thead>
                    <tr>
                        <th class="text-left w-10">#</th>
                        <th class="text-left">Customer</th>
                        <th class="text-left">Kontak</th>
                        <th class="text-left hidden lg:table-cell">Ukuran</th>
                        <th class="text-center w-24">Sewa</th>
                        <th class="text-center w-24">Status</th>
                        <th class="text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                    <tr class="group">
                        <td class="text-xs" style="color: var(--text-soft)">
                            {{ $customers->firstItem() + $loop->index }}
                        </td>
                        <td>
                            <div class="flex items-center gap-3">
                                <img src="{{ $customer->photo_url }}" alt="{{ $customer->name }}"
                                     class="w-9 h-9 rounded-xl object-cover ring-2 ring-amber-100 flex-shrink-0">
                                <div class="min-w-0">
                                    <p class="font-semibold text-sm truncate" style="color: var(--text-dark)">{{ $customer->name }}</p>
                                    <p class="text-xs mt-0.5 truncate" style="color: var(--text-soft)">{{ $customer->email ?? '-' }}</p>
                                </div>
                            </div>
                        </td>
                        <td>
                            <p class="text-sm font-medium" style="color: var(--text-dark)">{{ $customer->phone }}</p>
                            @if($customer->address)
                            <p class="text-xs mt-0.5 truncate max-w-[160px]" style="color: var(--text-soft)">{{ $customer->address }}</p>
                            @endif
                        </td>
                        <td class="hidden lg:table-cell">
                            @if($customer->suit_size || $customer->shirt_size || $customer->trouser_size)
                            <div class="flex flex-wrap gap-1">
                                @if($customer->suit_size)
                                <span class="badge badge-gold text-[10px]">Jas: {{ $customer->suit_size }}</span>
                                @endif
                                @if($customer->shirt_size)
                                <span class="badge badge-gray text-[10px]">Kemeja: {{ $customer->shirt_size }}</span>
                                @endif
                                @if($customer->trouser_size)
                                <span class="badge badge-gray text-[10px]">Celana: {{ $customer->trouser_size }}</span>
                                @endif
                            </div>
                            @else
                            <span class="text-xs" style="color: var(--text-soft)">—</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="font-bold text-sm" style="color: var(--text-dark)">
                                {{ $customer->rentals_count ?? $customer->rentals->count() }}
                            </span>
                            <p class="text-[11px]" style="color: var(--text-soft)">transaksi</p>
                        </td>
                        <td class="text-center">
                            @if($customer->is_blacklisted)
                            <span class="badge badge-red">Blacklist</span>
                            @else
                            <span class="badge badge-green">Normal</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex items-center justify-center gap-1">
                                <a href="{{ route('customers.show', $customer) }}"
                                   class="p-1.5 rounded-lg hover:bg-gray-100 transition-colors" title="Detail"
                                   style="color: var(--text-soft)">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                </a>
                                <a href="{{ route('customers.edit', $customer) }}"
                                   class="p-1.5 rounded-lg hover:bg-gray-100 transition-colors" title="Edit"
                                   style="color: var(--text-soft)">
                                    <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                                </a>
                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', str_starts_with($customer->phone, '0') ? '62'.substr($customer->phone,1) : $customer->phone) }}"
                                   target="_blank"
                                   class="p-1.5 rounded-lg hover:bg-green-50 transition-colors" title="WhatsApp"
                                   style="color: #25D366">
                                    <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-16 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <div class="w-16 h-16 rounded-2xl flex items-center justify-center" style="background: var(--secondary)">
                                    <i data-lucide="users" class="w-8 h-8" style="color: var(--primary)"></i>
                                </div>
                                <p class="font-medium" style="color: var(--text-dark)">Belum ada data customer</p>
                                <a href="{{ route('customers.create') }}" class="btn-primary">
                                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                                    Tambah Customer
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($customers->hasPages())
        <div class="px-6 py-4 border-t" style="border-color: var(--border)">
            {{ $customers->links('components.pagination') }}
        </div>
        @endif
    </div>

    {{-- Pagination Mobile --}}
    @if($customers->hasPages())
    <div class="block sm:hidden">
        {{ $customers->links('components.pagination') }}
    </div>
    @endif

</div>
@endsection