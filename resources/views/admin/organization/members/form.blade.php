<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Organisasi</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">{{ $member ? 'Ubah anggota' : 'Tambah anggota' }}</h1>
        </div>
    </x-slot>

    <section class="ipm-card p-5 sm:p-8">
        <form method="POST" enctype="multipart/form-data" action="{{ $member ? route('admin.members.update', $member) : route('admin.members.store') }}" class="space-y-6">
            @csrf
            @if ($member)
                @method('PUT')
                <div class="rounded-lg bg-slate-50 p-4 text-sm text-slate-700">Periode: <span class="font-semibold">{{ $member->period->name }}</span>. Anggota hanya dapat dipindahkan antarbidang dalam periode yang sama.</div>
            @else
                <div>
                    <x-input-label for="period_id" value="Periode" />
                    <select id="period_id" name="period_id" class="ipm-input mt-2" required>
                        <option value="">Pilih periode</option>
                        @foreach ($periods as $period)
                            <option value="{{ $period->id }}" @selected(old('period_id') == $period->id)>{{ $period->name }} ({{ $period->status->value }})</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('period_id')" class="mt-2" />
                </div>
            @endif
            <div>
                <x-input-label for="bidang_id" value="Bidang" />
                <select id="bidang_id" name="bidang_id" class="ipm-input mt-2" required>
                    <option value="">Pilih bidang</option>
                    @foreach ($bidangs as $bidang)
                        <option value="{{ $bidang->id }}" @selected(old('bidang_id', $member?->bidang_id) == $bidang->id)>
                            {{ $bidang->period?->name ? $bidang->period->name.' — ' : '' }}{{ $bidang->name }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('bidang_id')" class="mt-2" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="name" value="Nama lengkap" />
                    <x-text-input id="name" name="name" class="mt-2" :value="old('name', $member?->name)" maxlength="150" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="position" value="Jabatan" />
                    <x-text-input id="position" name="position" class="mt-2" :value="old('position', $member?->position)" maxlength="120" required />
                    <x-input-error :messages="$errors->get('position')" class="mt-2" />
                </div>
            </div>
            <div>
                <x-input-label for="photo" value="Foto profil (opsional, JPG/PNG/WebP maks. 20 MB)" />
                <input id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp" class="ipm-input mt-2">
                <x-input-error :messages="$errors->get('photo')" class="mt-2" />
                @if ($member?->photo_path)
                    <img src="{{ asset('storage/'.$member->photo_path) }}" alt="Foto {{ $member->name }}" class="mt-3 h-20 w-20 rounded-full object-cover">
                @endif
            </div>
            <div>
                <x-input-label for="short_description" value="Keterangan singkat (opsional)" />
                <textarea id="short_description" name="short_description" rows="4" maxlength="2000" class="ipm-input mt-2">{{ old('short_description', $member?->short_description) }}</textarea>
                <x-input-error :messages="$errors->get('short_description')" class="mt-2" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="instagram_url" value="URL Instagram (opsional)" />
                    <x-text-input id="instagram_url" name="instagram_url" type="url" class="mt-2" :value="old('instagram_url', $member?->instagram_url)" maxlength="255" />
                    <x-input-error :messages="$errors->get('instagram_url')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="sort_order" value="Urutan tampil" />
                    <x-text-input id="sort_order" name="sort_order" type="number" class="mt-2" :value="old('sort_order', $member?->sort_order ?? 0)" min="0" max="999999" />
                    <x-input-error :messages="$errors->get('sort_order')" class="mt-2" />
                </div>
            </div>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.members.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Batal</a>
                <x-primary-button>{{ $member ? 'Simpan perubahan' : 'Simpan anggota' }}</x-primary-button>
            </div>
        </form>
    </section>
</x-app-layout>
