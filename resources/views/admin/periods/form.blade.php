<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Administrasi organisasi</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">
                {{ $period ? 'Ubah periode' : 'Tambah periode' }}
            </h1>
        </div>
    </x-slot>

    <section class="ipm-card p-5 sm:p-8">
        <form method="POST" action="{{ $period ? route('admin.periods.update', $period) : route('admin.periods.store') }}" class="space-y-6">
            @csrf
            @if ($period)
                @method('PUT')
            @endif

            <div>
                <x-input-label for="name" value="Nama periode" />
                <x-text-input id="name" name="name" type="text" class="mt-2" :value="old('name', $period?->name)" maxlength="150" required autofocus />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="start_year" value="Tahun mulai" />
                    <x-text-input id="start_year" name="start_year" type="number" class="mt-2" :value="old('start_year', $period?->start_year)" min="1900" max="9999" required />
                    <x-input-error :messages="$errors->get('start_year')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="end_year" value="Tahun selesai" />
                    <x-text-input id="end_year" name="end_year" type="number" class="mt-2" :value="old('end_year', $period?->end_year)" min="1900" max="9999" required />
                    <x-input-error :messages="$errors->get('end_year')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="description" value="Deskripsi (opsional)" />
                <textarea id="description" name="description" rows="5" maxlength="5000" class="ipm-input mt-2">{{ old('description', $period?->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>

            <div class="rounded-lg border border-amber-200 bg-[#FFFBEB] p-4 text-sm leading-6 text-slate-700">
                Perubahan data tidak mengubah status periode. Status diatur dari daftar periode; periode arsip tidak dapat diubah.
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.periods.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-700">
                    Batal
                </a>
                <x-primary-button>
                    {{ $period ? 'Simpan perubahan' : 'Simpan sebagai draft' }}
                </x-primary-button>
            </div>
        </form>
    </section>
</x-app-layout>
