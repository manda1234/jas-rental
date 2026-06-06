@extends('layouts.app')

@section('title', isset($customer) ? 'Edit Customer' : 'Tambah Customer')
@section('page-title', isset($customer) ? 'Edit Customer' : 'Tambah Customer Baru')
@section('subtitle', isset($customer) ? $customer->name : 'Input data pelanggan baru')

@section('content')
<div class="max-w-4xl mx-auto space-y-5">

    <form method="POST" action="{{ isset($customer) ? route('customers.update', $customer) : route('customers.store') }}"
          enctype="multipart/form-data" x-data="customerForm()">
        @csrf
        @if(isset($customer)) @method('PATCH') @endif

        <!-- Basic Info -->
        <div class="card p-6">
            <h3 class="font-playfair font-semibold text-base mb-5" style="color: var(--text-dark)">
                <i data-lucide="user" class="w-4 h-4 inline mr-2" style="color: var(--primary)"></i>
                Informasi Dasar
            </h3>
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">Nama Lengkap <span class="text-red-400">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $customer->name ?? '') }}"
                           class="form-input" placeholder="Nama lengkap customer" required>
                    @error('name')<p class="text-xs text-red-400 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">Nomor WhatsApp <span class="text-red-400">*</span></label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm font-medium" style="color: var(--text-soft)">+62</span>
                        <input type="text" name="phone" value="{{ old('phone', $customer->phone ?? '') }}"
                               class="form-input pl-12" placeholder="8123456789" required>
                    </div>
                    @error('phone')<p class="text-xs text-red-400 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">Email</label>
                    <input type="email" name="email" value="{{ old('email', $customer->email ?? '') }}"
                           class="form-input" placeholder="email@contoh.com">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">Nomor KTP/SIM</label>
                    <input type="text" name="id_number" value="{{ old('id_number', $customer->id_number ?? '') }}"
                           class="form-input" placeholder="3271234567890001">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">Alamat</label>
                    <textarea name="address" rows="2" class="form-input" placeholder="Alamat lengkap customer">{{ old('address', $customer->address ?? '') }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">Catatan</label>
                    <textarea name="notes" rows="2" class="form-input" placeholder="Catatan tambahan tentang customer">{{ old('notes', $customer->notes ?? '') }}</textarea>
                </div>
            </div>
        </div>

        <!-- Photos -->
        <div class="card p-6">
            <h3 class="font-playfair font-semibold text-base mb-5" style="color: var(--text-dark)">
                <i data-lucide="camera" class="w-4 h-4 inline mr-2" style="color: var(--primary)"></i>
                Foto
            </h3>
            <div class="grid sm:grid-cols-2 gap-6">
                <!-- Customer Photo -->
                <div>
                    <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">Foto Customer</label>
                    <div class="relative">
                        <div x-show="!photoPreview && !hasCurrentPhoto"
                             class="border-2 border-dashed rounded-xl p-8 text-center cursor-pointer transition-all hover:border-amber-400"
                             style="border-color: var(--border)"
                             @click="$refs.photoInput.click()">
                            <i data-lucide="image-plus" class="w-8 h-8 mx-auto mb-2" style="color: var(--primary)"></i>
                            <p class="text-sm" style="color: var(--text-soft)">Klik untuk upload foto</p>
                            <p class="text-xs mt-1" style="color: var(--border)">Max 2MB, JPG/PNG</p>
                        </div>
                        <div x-show="photoPreview || hasCurrentPhoto" class="relative">
                            <img :src="photoPreview || currentPhotoUrl" class="w-full h-40 object-cover rounded-xl">
                            <button type="button" @click="clearPhoto('photo')"
                                    class="absolute top-2 right-2 w-7 h-7 rounded-full flex items-center justify-center"
                                    style="background: rgba(0,0,0,0.5)">
                                <i data-lucide="x" class="w-3.5 h-3.5 text-white"></i>
                            </button>
                            <button type="button" @click="$refs.photoInput.click()"
                                    class="absolute bottom-2 right-2 btn-secondary text-xs px-2 py-1">
                                Ganti
                            </button>
                        </div>
                        <input type="file" x-ref="photoInput" name="photo" accept="image/*" class="hidden"
                               @change="previewPhoto($event, 'photo')">
                    </div>
                </div>

                <!-- ID Photo -->
                <div>
                    <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">Foto KTP/SIM</label>
                    <div class="relative">
                        <div x-show="!idPhotoPreview && !hasCurrentIdPhoto"
                             class="border-2 border-dashed rounded-xl p-8 text-center cursor-pointer transition-all hover:border-amber-400"
                             style="border-color: var(--border)"
                             @click="$refs.idPhotoInput.click()">
                            <i data-lucide="credit-card" class="w-8 h-8 mx-auto mb-2" style="color: var(--primary)"></i>
                            <p class="text-sm" style="color: var(--text-soft)">Klik untuk upload foto KTP/SIM</p>
                            <p class="text-xs mt-1" style="color: var(--border)">Max 2MB, JPG/PNG</p>
                        </div>
                        <div x-show="idPhotoPreview || hasCurrentIdPhoto" class="relative">
                            <img :src="idPhotoPreview || currentIdPhotoUrl" class="w-full h-40 object-cover rounded-xl">
                            <button type="button" @click="clearPhoto('id_photo')"
                                    class="absolute top-2 right-2 w-7 h-7 rounded-full flex items-center justify-center"
                                    style="background: rgba(0,0,0,0.5)">
                                <i data-lucide="x" class="w-3.5 h-3.5 text-white"></i>
                            </button>
                        </div>
                        <input type="file" x-ref="idPhotoInput" name="id_photo" accept="image/*" class="hidden"
                               @change="previewPhoto($event, 'id_photo')">
                    </div>
                </div>
            </div>
        </div>

        <!-- Body Measurements -->
        <div class="card p-6">
            <h3 class="font-playfair font-semibold text-base mb-5" style="color: var(--text-dark)">
                <i data-lucide="ruler" class="w-4 h-4 inline mr-2" style="color: var(--primary)"></i>
                Ukuran Badan
            </h3>

            <!-- Size sections -->
            <div class="mb-4">
                <p class="text-xs font-semibold uppercase tracking-wider mb-3" style="color: var(--text-soft)">Ukuran Pakaian</p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    @foreach([
                        ['suit_size', 'Ukuran Jas', 'S, M, L, XL, XXL'],
                        ['shirt_size', 'Ukuran Kemeja', 'S, M, L, XL'],
                        ['trouser_size', 'Ukuran Celana', '28, 30, 32, 34...'],
                        ['shoe_size', 'Ukuran Sepatu', '40, 41, 42, 43...'],
                    ] as [$field, $label, $placeholder])
                    <div>
                        <label class="block text-xs font-medium mb-1" style="color: var(--text-dark)">{{ $label }}</label>
                        <input type="text" name="{{ $field }}" value="{{ old($field, $customer->$field ?? '') }}"
                               class="form-input text-center" placeholder="{{ $placeholder }}">
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="mb-4">
                <p class="text-xs font-semibold uppercase tracking-wider mb-3" style="color: var(--text-soft)">Ukuran Tubuh (cm/kg)</p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    @foreach([
                        ['chest', 'Lingkar Dada', 'cm'],
                        ['waist', 'Lingkar Pinggang', 'cm'],
                        ['hip', 'Lingkar Pinggul', 'cm'],
                        ['height', 'Tinggi Badan', 'cm'],
                        ['weight', 'Berat Badan', 'kg'],
                    ] as [$field, $label, $unit])
                    <div>
                        <label class="block text-xs font-medium mb-1" style="color: var(--text-dark)">{{ $label }}</label>
                        <div class="relative">
                            <input type="text" name="{{ $field }}" value="{{ old($field, $customer->$field ?? '') }}"
                                   class="form-input pr-9" placeholder="0">
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-medium" style="color: var(--text-soft)">{{ $unit }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1.5" style="color: var(--text-dark)">Catatan Ukuran Khusus</label>
                <textarea name="body_notes" rows="2" class="form-input" placeholder="Catatan khusus ukuran (misal: bahu lebar, lengan panjang, perlu penyesuaian celana...)">{{ old('body_notes', $customer->body_notes ?? '') }}</textarea>
            </div>
        </div>

        <!-- Submit -->
        <div class="flex items-center justify-between">
            <a href="{{ isset($customer) ? route('customers.show', $customer) : route('customers.index') }}" class="btn-secondary">
                <i data-lucide="x" class="w-4 h-4"></i>
                Batal
            </a>
            <button type="submit" class="btn-primary px-8">
                <i data-lucide="{{ isset($customer) ? 'save' : 'user-plus' }}" class="w-4 h-4"></i>
                {{ isset($customer) ? 'Simpan Perubahan' : 'Tambah Customer' }}
            </button>
        </div>

    </form>
</div>
@endsection

@push('scripts')
<script>
function customerForm() {
    return {
        photoPreview: null,
        idPhotoPreview: null,
        hasCurrentPhoto: {{ isset($customer) && $customer->photo ? 'true' : 'false' }},
        hasCurrentIdPhoto: {{ isset($customer) && $customer->id_photo ? 'true' : 'false' }},
        currentPhotoUrl: '{{ isset($customer) && $customer->photo ? asset("storage/".$customer->photo) : "" }}',
        currentIdPhotoUrl: '{{ isset($customer) && $customer->id_photo ? asset("storage/".$customer->id_photo) : "" }}',

        previewPhoto(event, type) {
            const file = event.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = e => {
                if (type === 'photo') { this.photoPreview = e.target.result; this.hasCurrentPhoto = true; }
                else { this.idPhotoPreview = e.target.result; this.hasCurrentIdPhoto = true; }
            };
            reader.readAsDataURL(file);
        },

        clearPhoto(type) {
            if (type === 'photo') { this.photoPreview = null; this.hasCurrentPhoto = false; this.$refs.photoInput.value = ''; }
            else { this.idPhotoPreview = null; this.hasCurrentIdPhoto = false; this.$refs.idPhotoInput.value = ''; }
        }
    }
}
</script>
@endpush
