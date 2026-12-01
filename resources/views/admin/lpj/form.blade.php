<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Administrasi peserta</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">{{ $document ? 'Ubah dokumen LPJ' : 'Tambah dokumen LPJ' }}</h1>
        </div>
    </x-slot>

    <section class="ipm-card p-5 sm:p-8">
        <form method="POST" enctype="multipart/form-data" action="{{ $document ? route('admin.lpj.update', $document) : route('admin.lpj.store') }}" class="space-y-6">
            @csrf
            @if ($document)
                @method('PUT')
                <div class="rounded-lg bg-slate-50 p-4 text-sm text-slate-700">
                    Periode: <span class="font-semibold">{{ $document->period->name }}</span>. Dokumen tidak dapat dipindahkan ke periode lain.
                </div>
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
                <x-input-label for="title" value="Judul laporan" />
                <x-text-input id="title" name="title" class="mt-2" :value="old('title', $document?->title)" maxlength="180" required />
                <x-input-error :messages="$errors->get('title')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="description" value="Keterangan (opsional)" />
                <textarea id="description" name="description" rows="4" maxlength="10000" class="ipm-input mt-2">{{ old('description', $document?->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="document" value="{{ $document ? 'Ganti berkas PDF (opsional, maks. 20 MB)' : 'Berkas laporan (PDF, maks. 20 MB)' }}" />
                <input id="document" name="document" type="file" accept=".pdf,application/pdf" @required(! $document) class="ipm-input mt-2">
                <x-input-error :messages="$errors->get('document')" class="mt-2" />
                @if ($document)
                    <p class="mt-2 text-sm text-slate-600">Berkas saat ini: {{ $document->original_file_name }}</p>
                    <a href="{{ route('admin.lpj.download', $document) }}" class="mt-1 inline-block text-sm font-semibold text-green-800 hover:underline">Unduh berkas saat ini</a>
                @endif
            </div>
            <div>
                <x-input-label for="status" value="Status publikasi" />
                <select id="status" name="status" class="ipm-input mt-2" required>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $document?->status?->value ?? 'draft') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Dokumen draft hanya terlihat di administrasi. Dokumen terbit dapat diunduh peserta yang sudah terverifikasi.</p>
                <x-input-error :messages="$errors->get('status')" class="mt-2" />
            </div>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.lpj.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Batal</a>
                <x-primary-button>{{ $document ? 'Simpan perubahan' : 'Simpan dokumen' }}</x-primary-button>
            </div>
        </form>
    </section>
</x-app-layout>
