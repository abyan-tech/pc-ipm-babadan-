<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">{{ $musycab->name }}</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">{{ $candidate ? 'Ubah kandidat' : 'Tambah kandidat' }}</h1>
        </div>
    </x-slot>

    <section class="ipm-card p-5 sm:p-8">
        <form method="POST" action="{{ $candidate ? route('admin.musycabs.candidates.update', [$musycab, $candidate]) : route('admin.musycabs.candidates.store', $musycab) }}" class="space-y-6">
            @csrf
            @if ($candidate)
                @method('PUT')
            @endif
            <div>
                <x-input-label for="name" value="Nama kandidat" />
                <x-text-input id="name" name="name" class="mt-2" :value="old('name', $candidate?->name)" maxlength="180" required autofocus />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="origin_name" value="Asal ranting / sekolah" />
                <x-text-input id="origin_name" name="origin_name" class="mt-2" :value="old('origin_name', $candidate?->origin_name)" maxlength="180" required />
                <x-input-error :messages="$errors->get('origin_name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="candidate_number" value="Nomor kandidat (opsional)" />
                <x-text-input id="candidate_number" name="candidate_number" type="number" min="1" max="65535" class="mt-2" :value="old('candidate_number', $candidate?->candidate_number)" />
                <x-input-error :messages="$errors->get('candidate_number')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="biography" value="Profil singkat (opsional)" />
                <textarea id="biography" name="biography" rows="5" maxlength="5000" class="ipm-input mt-2">{{ old('biography', $candidate?->biography) }}</textarea>
                <x-input-error :messages="$errors->get('biography')" class="mt-2" />
            </div>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.musycabs.candidates.show', $musycab) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Batal</a>
                <x-primary-button>{{ $candidate ? 'Simpan perubahan' : 'Tambah kandidat' }}</x-primary-button>
            </div>
        </form>
    </section>
</x-app-layout>
