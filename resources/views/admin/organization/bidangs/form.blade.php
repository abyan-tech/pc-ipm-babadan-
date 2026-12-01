<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Organisasi</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">{{ $bidang ? 'Ubah bidang' : 'Tambah bidang' }}</h1>
        </div>
    </x-slot>

    <section class="ipm-card p-5 sm:p-8">
        <form method="POST" action="{{ $bidang ? route('admin.bidangs.update', $bidang) : route('admin.bidangs.store') }}" class="space-y-6">
            @csrf
            @if ($bidang)
                @method('PUT')
                <div class="rounded-lg bg-slate-50 p-4 text-sm text-slate-700">Periode: <span class="font-semibold">{{ $bidang->period->name }}</span>. Bidang tidak dapat dipindahkan ke periode lain.</div>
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
                    @if ($periods->isEmpty())
                        <p class="mt-2 text-sm text-amber-700">Belum ada periode draft atau aktif yang dapat dikelola.</p>
                    @endif
                </div>
            @endif
            <div>
                <x-input-label for="name" value="Nama bidang" />
                <x-text-input id="name" name="name" class="mt-2" :value="old('name', $bidang?->name)" maxlength="120" required autofocus />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="description" value="Deskripsi (opsional)" />
                <textarea id="description" name="description" rows="5" maxlength="5000" class="ipm-input mt-2">{{ old('description', $bidang?->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="sort_order" value="Urutan tampil" />
                <x-text-input id="sort_order" name="sort_order" type="number" class="mt-2" :value="old('sort_order', $bidang?->sort_order ?? 0)" min="0" max="999999" />
                <x-input-error :messages="$errors->get('sort_order')" class="mt-2" />
            </div>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.bidangs.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Batal</a>
                <x-primary-button>{{ $bidang ? 'Simpan perubahan' : 'Simpan bidang' }}</x-primary-button>
            </div>
        </form>
    </section>
</x-app-layout>
