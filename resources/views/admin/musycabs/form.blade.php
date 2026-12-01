<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Penyelenggaraan MUSYCAB</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">{{ $musycab ? 'Ubah data MUSYCAB' : 'Tambah data MUSYCAB' }}</h1>
        </div>
    </x-slot>

    <section class="ipm-card p-5 sm:p-8">
        <form method="POST" action="{{ $musycab ? route('admin.musycabs.update', $musycab) : route('admin.musycabs.store') }}" class="space-y-6">
            @csrf
            @if ($musycab)
                @method('PUT')
                <div class="rounded-lg bg-slate-50 p-4 text-sm text-slate-700">Periode: <span class="font-semibold">{{ $musycab->period->name }}</span>. Kegiatan tidak dapat dipindahkan ke periode lain.</div>
            @else
                <div>
                    <x-input-label for="period_id" value="Periode kepengurusan" />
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
                <x-input-label for="name" value="Nama kegiatan" />
                <x-text-input id="name" name="name" class="mt-2" :value="old('name', $musycab?->name)" maxlength="180" required />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="description" value="Keterangan (opsional)" />
                <textarea id="description" name="description" rows="4" maxlength="10000" class="ipm-input mt-2">{{ old('description', $musycab?->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="venue" value="Tempat (opsional)" />
                <x-text-input id="venue" name="venue" class="mt-2" :value="old('venue', $musycab?->venue)" maxlength="180" />
                <x-input-error :messages="$errors->get('venue')" class="mt-2" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="starts_at" value="Tanggal mulai (opsional)" />
                    <x-text-input id="starts_at" name="starts_at" type="date" class="mt-2" :value="old('starts_at', $musycab?->starts_at?->format('Y-m-d'))" />
                    <x-input-error :messages="$errors->get('starts_at')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="ends_at" value="Tanggal selesai (opsional)" />
                    <x-text-input id="ends_at" name="ends_at" type="date" class="mt-2" :value="old('ends_at', $musycab?->ends_at?->format('Y-m-d'))" />
                    <x-input-error :messages="$errors->get('ends_at')" class="mt-2" />
                </div>
            </div>
            <div>
                <x-input-label for="status" value="Status kegiatan" />
                <select id="status" name="status" class="ipm-input mt-2" required>
                    @foreach (\App\Enums\MusycabStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $musycab?->status?->value ?? 'planned') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('status')" class="mt-2" />
            </div>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.musycabs.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Batal</a>
                <x-primary-button>{{ $musycab ? 'Simpan perubahan' : 'Simpan MUSYCAB' }}</x-primary-button>
            </div>
        </form>
    </section>
</x-app-layout>
