{{--
    FILE: resources/views/rentals/create.blade.php
    
    PERUBAHAN DARI VERSI LAMA:
    1. Durasi sewa fixed 3 hari (tidak bisa diubah user)
    2. Subtotal = harga_paket × qty (TIDAK dikali hari)
    3. Tampilan konfirmasi menyebutkan "paket 3 hari"
    
    Salin SELURUH section @push('scripts') ini untuk menggantikan yang lama.
--}}

@extends('layouts.app')

@section('title', 'Buat Penyewaan Baru')
@section('page-title', 'Penyewaan Baru')
@section('subtitle', 'Buat transaksi penyewaan jas baru')

@section('content')
<div x-data="rentalForm()" class="space-y-4">

    {{-- ===== STEP INDICATOR ===== --}}
    <div class="card p-4">
        <div class="flex items-center justify-between">
            @foreach(['Pilih Customer', 'Pilih Barang', 'Jaminan & Bayar', 'Konfirmasi'] as $i => $step)
            <div class="flex items-center {{ $loop->last ? '' : 'flex-1' }}">
                <div class="flex items-center gap-1.5 sm:gap-2">
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full flex-shrink-0 flex items-center justify-center text-xs sm:text-sm font-semibold transition-all"
                         :class="currentStep > {{ $i + 1 }} ? 'bg-green-500 text-white' : ''"
                         :style="currentStep === {{ $i + 1 }} ? 'background: linear-gradient(135deg, #D6B98C, #C4A478); color: #1E1A16' : currentStep > {{ $i + 1 }} ? '' : 'background: var(--secondary); color: var(--text-soft)'">
                        <template x-if="currentStep > {{ $i + 1 }}">
                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        </template>
                        <template x-if="currentStep <= {{ $i + 1 }}">
                            <span>{{ $i + 1 }}</span>
                        </template>
                    </div>
                    <span class="hidden sm:block text-[10px] md:text-xs font-medium leading-tight"
                          :style="currentStep === {{ $i + 1 }} ? 'color: var(--primary)' : 'color: var(--text-soft)'">
                        <span class="hidden md:inline">{{ $step }}</span>
                        <span class="md:hidden">{{ ['Customer','Barang','Jaminan','Review'][$i] }}</span>
                    </span>
                </div>
                @if(!$loop->last)
                <div class="flex-1 h-px mx-1.5 sm:mx-3"
                     :style="currentStep > {{ $i + 1 }} ? 'background: #D6B98C' : 'background: var(--border)'"></div>
                @endif
            </div>
            @endforeach
        </div>
    </div>

    <form method="POST" action="{{ route('rentals.store') }}" @submit.prevent="submitForm">
        @csrf

        {{-- ===== STEP 1: CUSTOMER ===== --}}
        <div x-show="currentStep === 1" class="space-y-4">
            <div class="card p-4 sm:p-6">
                <h3 class="font-playfair font-semibold text-base mb-4" style="color: var(--text-dark)">Pilih Customer</h3>

                <div class="relative mb-4">
                    <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4" style="color: var(--text-soft)"></i>
                    <input type="text" placeholder="Cari nama atau nomor HP customer..."
                           class="form-input pl-10 w-full"
                           x-model="customerSearch"
                           @input.debounce.300="searchCustomers"
                           @keydown.escape="showCustomerResults = false">

                    <div x-show="showCustomerResults && customerResults.length > 0"
                         @click.outside="showCustomerResults = false"
                         class="absolute top-full left-0 right-0 mt-1 rounded-xl shadow-xl border z-20 overflow-hidden"
                         style="background: #FFFFFF; border-color: var(--border);">
                        <template x-for="c in customerResults" :key="c.id">
                            <div @click="selectCustomer(c)"
                                 class="flex items-center gap-3 p-3 cursor-pointer hover:bg-amber-50/50 transition-colors">
                                <img :src="c.photo || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(c.name) + '&background=E8DED1&color=2B2B2B&size=64'"
                                     class="w-9 h-9 rounded-full object-cover flex-shrink-0">
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium truncate" style="color: var(--text-dark)" x-text="c.name"></p>
                                    <p class="text-xs" style="color: var(--text-soft)" x-text="c.phone"></p>
                                </div>
                                <div class="flex-shrink-0">
                                    <template x-if="c.nik">
                                        <span class="text-xs px-2 py-0.5 rounded-full" style="background: #F0FDF4; color: #166534;">NIK ✓</span>
                                    </template>
                                    <template x-if="!c.nik">
                                        <span class="text-xs px-2 py-0.5 rounded-full" style="background: #FFF8F0; color: #B45309;">NIK kosong</span>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <template x-if="selectedCustomer">
                    <div class="flex items-center gap-3 sm:gap-4 p-3 sm:p-4 rounded-xl border-2" style="border-color: #D6B98C; background: #FFFDF9;">
                        <img :src="selectedCustomer.photo || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(selectedCustomer.name) + '&background=E8DED1&color=2B2B2B&size=128'"
                             class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl object-cover flex-shrink-0">
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold truncate" style="color: var(--text-dark)" x-text="selectedCustomer.name"></p>
                            <p class="text-sm" style="color: var(--text-soft)" x-text="selectedCustomer.phone"></p>
                        </div>
                        <button type="button" @click="clearCustomer()"
                                class="p-2 rounded-lg hover:bg-gray-100 transition-colors flex-shrink-0" style="color: var(--text-soft)">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                        <input type="hidden" name="customer_id" :value="selectedCustomer.id">
                    </div>
                </template>

                <div class="flex items-center gap-3 mt-3">
                    <div class="h-px flex-1" style="background: var(--border)"></div>
                    <span class="text-xs" style="color: var(--text-soft)">atau</span>
                    <div class="h-px flex-1" style="background: var(--border)"></div>
                </div>
                <div class="mt-3 text-center">
                    <a href="{{ route('customers.create') }}?redirect={{ route('rentals.create') }}" class="btn-secondary text-sm">
                        <i data-lucide="user-plus" class="w-4 h-4"></i>
                        Tambah Customer Baru
                    </a>
                </div>
            </div>

            {{-- Informasi Sewa — Durasi FIXED 3 hari --}}
            <div class="card p-4 sm:p-6">
                <h3 class="font-playfair font-semibold text-base mb-4" style="color: var(--text-dark)">Informasi Sewa</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">
                            Tanggal Mulai <span class="text-red-400">*</span>
                        </label>
                        <input type="date" name="rental_date" x-model="rentalDate"
                               :min="today" class="form-input w-full" required>
                        {{-- Duration dikirim sebagai hidden (selalu 3) --}}
                        <input type="hidden" name="duration_days" value="{{ $durationDays }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5" style="color: var(--text-soft)">
                            Tanggal Jatuh Tempo
                        </label>
                        <div class="form-input flex items-center gap-2" style="background: var(--secondary); cursor: default;">
                            <i data-lucide="calendar" class="w-4 h-4 flex-shrink-0" style="color: var(--primary)"></i>
                            <span class="text-sm font-medium truncate" style="color: var(--text-dark)" x-text="returnDate"></span>
                        </div>
                    </div>
                </div>
                {{-- Info paket --}}
                <div class="mt-3 p-3 rounded-xl flex items-center gap-2"
                     style="background: #FFFDF0; border: 1px solid #F6E4B0">
                    <i data-lucide="info" class="w-4 h-4 flex-shrink-0" style="color: #B45309"></i>
                    <p class="text-xs" style="color: #92400E">
                        Durasi sewa <strong>{{ $durationDays }} hari</strong> (paket tetap).
                        Harga sudah termasuk seluruh durasi sewa.
                    </p>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="button" @click="nextStep"
                        :disabled="!selectedCustomer || !rentalDate"
                        class="btn-primary"
                        :class="(!selectedCustomer || !rentalDate) ? 'opacity-50 cursor-not-allowed' : ''">
                    Lanjut Pilih Barang
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        {{-- ===== STEP 2: PRODUCTS ===== --}}
        <div x-show="currentStep === 2" class="space-y-4">
            <div class="card p-4 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                    <h3 class="font-playfair font-semibold text-base" style="color: var(--text-dark)">Pilih Barang</h3>
                    <div class="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
                        <div class="flex gap-2 w-max sm:w-auto flex-wrap sm:flex-nowrap">
                            <button type="button" @click="filterCategory = null"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium transition-all whitespace-nowrap flex-shrink-0"
                                    :style="!filterCategory ? 'background: var(--primary); color: #1E1A16' : 'background: var(--secondary); color: var(--text-soft)'">
                                Semua
                            </button>
                            @foreach($categories as $cat)
                            <button type="button" @click="filterCategory = {{ $cat->id }}"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium transition-all whitespace-nowrap flex-shrink-0"
                                    :style="filterCategory === {{ $cat->id }} ? 'background: var(--primary); color: #1E1A16' : 'background: var(--secondary); color: var(--text-soft)'">
                                {{ $cat->name }}
                            </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="relative mb-4">
                    <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4" style="color: var(--text-soft)"></i>
                    <input type="text" placeholder="Cari nama, kode, ukuran..."
                           class="form-input pl-10 w-full" x-model="productSearch">
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2 sm:gap-3 max-h-96 overflow-y-auto pr-1">
                    @foreach($products as $product)
                    <div x-show="(!filterCategory || filterCategory === {{ $product->category_id }}) &&
                                 (!productSearch || '{{ strtolower($product->name . ' ' . $product->code . ' ' . $product->size) }}'.includes(productSearch.toLowerCase()))"
                         @click="toggleProduct({{ $product->id }}, '{{ addslashes($product->name) }}', '{{ $product->size }}', '{{ $product->color }}', {{ $product->rental_price }}, {{ $product->stock_available }})"
                         class="relative p-2 sm:p-3 rounded-xl border-2 cursor-pointer transition-all select-none"
                         :class="isSelected({{ $product->id }}) ? 'border-amber-400' : 'border-transparent'"
                         :style="isSelected({{ $product->id }}) ? 'background: #FFFDF9;' : 'background: var(--bg-main);'">

                        <div class="absolute top-2 right-2 w-4 h-4 sm:w-5 sm:h-5 rounded-full border-2 flex items-center justify-center transition-all"
                             :class="isSelected({{ $product->id }}) ? '' : 'border-gray-300'"
                             :style="isSelected({{ $product->id }}) ? 'background: linear-gradient(135deg, #D6B98C, #C4A478); border-color: #D6B98C' : ''">
                            <i data-lucide="check" class="w-2.5 h-2.5 text-white" x-show="isSelected({{ $product->id }})"></i>
                        </div>

                        @if($product->photo)
                        <img src="{{ asset('storage/' . $product->photo) }}" alt="{{ $product->name }}"
                             class="w-full h-20 sm:h-28 object-cover rounded-lg mb-2">
                        @else
                        <div class="w-full h-20 sm:h-28 rounded-lg mb-2 flex items-center justify-center" style="background: var(--secondary)">
                            <i data-lucide="shirt" class="w-8 h-8 sm:w-10 sm:h-10" style="color: var(--primary)"></i>
                        </div>
                        @endif

                        <p class="text-xs font-semibold truncate" style="color: var(--text-dark)">{{ $product->name }}</p>
                        <div class="flex items-center justify-between mt-1">
                            <span class="text-[10px] sm:text-xs truncate" style="color: var(--text-soft)">{{ $product->size }}</span>
                            <span class="text-[10px] sm:text-xs flex-shrink-0" style="color: #10B981">{{ $product->stock_available }} stok</span>
                        </div>
                        {{-- Label "paket" bukan per hari --}}
                        <p class="text-[10px] sm:text-xs font-bold mt-1" style="color: var(--primary)">
                            Rp {{ number_format($product->rental_price, 0, ',', '.') }}/paket
                        </p>
                    </div>
                    @endforeach
                </div>
            </div>

            <template x-if="selectedItems.length > 0">
                <div class="card p-4">
                    <h4 class="font-semibold text-sm mb-3" style="color: var(--text-dark)">
                        Barang Dipilih (<span x-text="selectedItems.length"></span>)
                    </h4>
                    <div class="space-y-2">
                        <template x-for="item in selectedItems" :key="item.id">
                            <div class="flex items-center gap-2 sm:gap-3 p-2.5 rounded-lg" style="background: var(--bg-main)">
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium truncate" style="color: var(--text-dark)" x-text="item.name"></p>
                                    <p class="text-xs" style="color: var(--text-soft)"
                                       x-text="item.size + (item.color ? ' · ' + item.color : '') + ' · paket 3 hari'"></p>
                                </div>
                                <div class="flex items-center gap-1.5 flex-shrink-0">
                                    <button type="button" @click="decreaseQty(item.id)"
                                            class="w-6 h-6 rounded-full flex items-center justify-center transition-colors hover:bg-gray-200"
                                            style="background: var(--secondary)">
                                        <i data-lucide="minus" class="w-3 h-3" style="color: var(--text-dark)"></i>
                                    </button>
                                    <span class="w-5 text-center text-sm font-bold" style="color: var(--text-dark)" x-text="item.qty"></span>
                                    <button type="button" @click="increaseQty(item.id)"
                                            class="w-6 h-6 rounded-full flex items-center justify-center transition-colors hover:bg-gray-200"
                                            style="background: var(--secondary)">
                                        <i data-lucide="plus" class="w-3 h-3" style="color: var(--text-dark)"></i>
                                    </button>
                                </div>
                                {{-- Subtotal = harga × qty (tanpa × hari) --}}
                                <p class="text-sm font-semibold hidden sm:block w-24 text-right flex-shrink-0"
                                   style="color: var(--text-dark)"
                                   x-text="'Rp ' + formatNumber(item.price * item.qty)"></p>
                                <button type="button" @click="removeItem(item.id)"
                                        class="p-1 rounded hover:bg-red-50 transition-colors flex-shrink-0"
                                        style="color: #E74C3C">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </template>
                    </div>

                    <div class="mt-3 pt-3 border-t flex justify-between items-center" style="border-color: var(--border)">
                        <span class="text-sm font-semibold" style="color: var(--text-soft)">Subtotal</span>
                        <span class="text-lg font-bold" style="color: var(--text-dark)" x-text="'Rp ' + formatNumber(subtotal)"></span>
                    </div>

                    <template x-for="(item, idx) in selectedItems" :key="'hidden-' + item.id">
                        <div>
                            <input type="hidden" :name="'items[' + idx + '][product_id]'" :value="item.id">
                            <input type="hidden" :name="'items[' + idx + '][quantity]'" :value="item.qty">
                        </div>
                    </template>
                </div>
            </template>

            <div class="flex justify-between">
                <button type="button" @click="prevStep" class="btn-secondary">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Kembali</span>
                </button>
                <button type="button" @click="nextStep" :disabled="selectedItems.length === 0"
                        class="btn-primary"
                        :class="selectedItems.length === 0 ? 'opacity-50 cursor-not-allowed' : ''">
                    <span class="hidden sm:inline">Lanjut ke Jaminan</span>
                    <span class="sm:hidden">Lanjut</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        {{-- ===== STEP 3: GUARANTEE ===== --}}
        <div x-show="currentStep === 3" class="space-y-4">
            <div class="card p-4 sm:p-6">
                <h3 class="font-playfair font-semibold text-base mb-4" style="color: var(--text-dark)">Data Jaminan</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">
                            Jenis Jaminan <span class="text-red-400">*</span>
                        </label>
                        <select name="guarantee[type]" x-model="guaranteeType" class="form-input w-full" required>
                            <option value="">Pilih Jaminan</option>
                            <option value="ktp">KTP</option>
                            <option value="sim">SIM</option>
                            <option value="deposit">Deposit Uang</option>
                            <option value="custom">Jaminan Custom</option>
                        </select>
                    </div>

                    <template x-if="guaranteeType === 'ktp' || guaranteeType === 'sim'">
                        <div>
                            <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">
                                Nomor Identitas
                                <span class="ml-1.5 text-xs font-normal px-1.5 py-0.5 rounded" style="background: var(--secondary); color: var(--text-soft);">Otomatis</span>
                            </label>
                            <div class="relative">
                                <input type="text" name="guarantee[id_number]"
                                       :value="selectedCustomer?.nik || ''"
                                       class="form-input pr-10 w-full" readonly
                                       style="background: var(--secondary); color: var(--text-dark); cursor: default;">
                                <i data-lucide="lock" class="absolute right-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5" style="color: var(--text-soft);"></i>
                            </div>
                        </div>
                    </template>

                    <template x-if="guaranteeType === 'deposit'">
                        <div>
                            <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">Nominal Deposit</label>
                            <input type="number" name="guarantee[deposit_amount]" class="form-input w-full" placeholder="0">
                        </div>
                    </template>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">
                            Nama pada Identitas
                            <span class="ml-1.5 text-xs font-normal px-1.5 py-0.5 rounded" style="background: var(--secondary); color: var(--text-soft);">Otomatis</span>
                        </label>
                        <div class="relative">
                            <input type="text" name="guarantee[id_name]" :value="selectedCustomer?.name || ''"
                                   class="form-input pr-10 w-full" readonly
                                   style="background: var(--secondary); color: var(--text-dark); cursor: default;">
                            <i data-lucide="lock" class="absolute right-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5" style="color: var(--text-soft);"></i>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">Catatan</label>
                        <input type="text" name="guarantee[description]" class="form-input w-full" placeholder="Keterangan tambahan">
                    </div>
                </div>
            </div>

            <div class="card p-4 sm:p-6">
                <h3 class="font-playfair font-semibold text-base mb-4" style="color: var(--text-dark)">Diskon & Catatan</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">Diskon (Rp)</label>
                        <input type="number" name="discount" x-model="discount" min="0" class="form-input w-full" placeholder="0">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">Catatan</label>
                        <input type="text" name="notes" class="form-input w-full" placeholder="Catatan tambahan...">
                    </div>
                </div>

                <div class="mt-4 p-4 rounded-xl" style="background: var(--bg-main)">
                    <div class="space-y-2">
                        <div class="flex justify-between text-sm">
                            <span style="color: var(--text-soft)">Subtotal</span>
                            <span style="color: var(--text-dark)" x-text="'Rp ' + formatNumber(subtotal)"></span>
                        </div>
                        <div class="flex justify-between text-sm" x-show="discount > 0">
                            <span style="color: var(--text-soft)">Diskon</span>
                            <span style="color: #E74C3C" x-text="'-Rp ' + formatNumber(discount)"></span>
                        </div>
                        <div class="pt-2 border-t flex justify-between" style="border-color: var(--border)">
                            <span class="font-bold" style="color: var(--text-dark)">Total</span>
                            <span class="text-xl font-bold" style="color: var(--primary)" x-text="'Rp ' + formatNumber(total)"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-between">
                <button type="button" @click="prevStep" class="btn-secondary">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Kembali</span>
                </button>
                <button type="button" @click="nextStep" :disabled="!guaranteeType"
                        class="btn-primary" :class="!guaranteeType ? 'opacity-50 cursor-not-allowed' : ''">
                    <span class="hidden sm:inline">Review & Konfirmasi</span>
                    <span class="sm:hidden">Review</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        {{-- ===== STEP 4: CONFIRMATION ===== --}}
        <div x-show="currentStep === 4" class="space-y-4">
            <div class="card p-4 sm:p-6">
                <h3 class="font-playfair font-semibold text-base mb-4" style="color: var(--text-dark)">Konfirmasi Penyewaan</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 sm:gap-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--text-soft)">Customer</p>
                        <template x-if="selectedCustomer">
                            <div class="flex items-center gap-3">
                                <img :src="selectedCustomer.photo || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(selectedCustomer.name) + '&background=E8DED1&color=2B2B2B&size=64'"
                                     class="w-10 h-10 rounded-full flex-shrink-0">
                                <div class="min-w-0">
                                    <p class="font-semibold truncate" style="color: var(--text-dark)" x-text="selectedCustomer.name"></p>
                                    <p class="text-sm" style="color: var(--text-soft)" x-text="selectedCustomer.phone"></p>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--text-soft)">Jadwal</p>
                        <p class="text-sm" style="color: var(--text-dark)">
                            <span x-text="rentalDate"></span> → <span x-text="returnDate"></span>
                        </p>
                        {{-- Durasi paket tetap --}}
                        <p class="text-xs mt-1" style="color: var(--text-soft)">
                            3 hari (paket tetap)
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <p class="text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--text-soft)">Barang Disewa</p>
                        <div class="space-y-1.5">
                            <template x-for="item in selectedItems" :key="'conf-' + item.id">
                                <div class="flex items-start sm:items-center justify-between gap-2 p-2.5 rounded-lg" style="background: var(--bg-main)">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium truncate" style="color: var(--text-dark)"
                                           x-text="item.name + ' (' + item.size + ')'"></p>
                                        {{-- Tampilkan sebagai paket, bukan per hari --}}
                                        <p class="text-xs" style="color: var(--text-soft)"
                                           x-text="item.qty + ' × Rp ' + formatNumber(item.price) + ' (paket 3 hari)'"></p>
                                    </div>
                                    <p class="font-semibold text-sm flex-shrink-0" style="color: var(--text-dark)"
                                       x-text="'Rp ' + formatNumber(item.price * item.qty)"></p>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="sm:col-span-2 pt-4 border-t" style="border-color: var(--border)">
                        <div class="flex justify-between items-center">
                            <span class="font-bold text-lg" style="color: var(--text-dark)">Total Bayar</span>
                            <span class="text-xl sm:text-2xl font-bold font-playfair" style="color: var(--primary)"
                                  x-text="'Rp ' + formatNumber(total)"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-between">
                <button type="button" @click="prevStep" class="btn-secondary">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Kembali</span>
                </button>
                <button type="submit" class="btn-primary px-6 sm:px-8"
                        :class="isSubmitting ? 'opacity-75 cursor-not-allowed' : ''"
                        :disabled="isSubmitting">
                    <template x-if="isSubmitting">
                        <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                    </template>
                    <template x-if="!isSubmitting">
                        <i data-lucide="check" class="w-4 h-4"></i>
                    </template>
                    <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan Penyewaan'"></span>
                </button>
            </div>
        </div>

    </form>
</div>
@endsection

@push('scripts')
<script>
function rentalForm() {
    return {
        currentStep: 1,
        selectedCustomer: null,
        customerSearch: '',
        customerResults: [],
        showCustomerResults: false,
        rentalDate: new Date().toISOString().split('T')[0],
        // ── DURASI FIXED 3 HARI ──────────────────────────────────────
        durationDays: {{ $durationDays }},
        filterCategory: null,
        productSearch: '',
        selectedItems: [],
        guaranteeType: '',
        discount: 0,
        isSubmitting: false,
        today: new Date().toISOString().split('T')[0],

        init() {
            this.$watch('selectedItems', () => {
                this.$nextTick(() => {
                    if (window.lucide) lucide.createIcons();
                });
            });
        },

        // Jatuh tempo = tanggal mulai + 3 hari
        get returnDate() {
            if (!this.rentalDate) return '-';
            const d = new Date(this.rentalDate);
            d.setDate(d.getDate() + this.durationDays);
            return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
        },

        // ── SUBTOTAL: harga_paket × qty (TIDAK dikali hari) ─────────
        get subtotal() {
            return this.selectedItems.reduce(
                (sum, i) => sum + (i.price * i.qty),
                0
            );
        },

        get total() {
            return Math.max(0, this.subtotal - parseFloat(this.discount || 0));
        },

        formatNumber(n) {
            return new Intl.NumberFormat('id-ID').format(n);
        },

        async searchCustomers() {
            if (this.customerSearch.length < 2) { this.customerResults = []; return; }
            const res = await fetch(`/customers/search?q=${encodeURIComponent(this.customerSearch)}`);
            this.customerResults = await res.json();
            this.showCustomerResults = true;
        },

        selectCustomer(c) {
            this.selectedCustomer = c;
            this.customerSearch = c.name;
            this.showCustomerResults = false;
            this.guaranteeType = '';
        },

        clearCustomer() {
            this.selectedCustomer = null;
            this.customerSearch = '';
            this.guaranteeType = '';
        },

        isSelected(id) {
            return this.selectedItems.some(i => i.id === id);
        },

        toggleProduct(id, name, size, color, price, stock) {
            const idx = this.selectedItems.findIndex(i => i.id === id);
            if (idx > -1) {
                this.selectedItems.splice(idx, 1);
            } else {
                this.selectedItems.push({ id, name, size, color, price, qty: 1, stock });
            }
        },

        increaseQty(id) {
            const item = this.selectedItems.find(i => i.id === id);
            if (item && item.qty < item.stock) item.qty++;
        },

        decreaseQty(id) {
            const item = this.selectedItems.find(i => i.id === id);
            if (item) {
                if (item.qty <= 1) this.removeItem(id);
                else item.qty--;
            }
        },

        removeItem(id) {
            this.selectedItems = this.selectedItems.filter(i => i.id !== id);
        },

        nextStep() { if (this.currentStep < 4) this.currentStep++; },
        prevStep() { if (this.currentStep > 1) this.currentStep--; },

        submitForm(e) {
            this.isSubmitting = true;
            e.target.submit();
        }
    }
}
</script>
@endpush