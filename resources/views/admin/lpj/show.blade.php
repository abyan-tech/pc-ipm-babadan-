<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-green-800">Administrasi peserta</p>
                <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Detail dokumen LPJ</h1>
            </div>
            <a href="{{ route('admin.lpj.index') }}" class="text-sm font-semibold text-green-800 hover:underline">Kembali ke daftar</a>
        </div>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
        <section class="ipm-card p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-amber-100 text-amber-900' => $document->status === \App\Enums\LpjDocumentStatus::Draft, 'bg-green-100 text-green-900' => $document->status === \App\Enums\LpjDocumentStatus::Published])>
                        {{ $document->status->label() }}
                    </span>
                    <h2 class="mt-3 font-heading text-xl font-bold text-slate-900">{{ $document->title }}</h2>
                </div>
                @can('update', $document)
                    <a href="{{ route('admin.lpj.edit', $document) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Ubah dokumen</a>
                @endcan
            </div>

            <dl class="mt-6 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Periode</dt>
                    <dd class="mt-1 text-sm text-slate-800">{{ $document->period->name }} ({{ $document->period->start_year }}–{{ $document->period->end_year }})</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Diunggah oleh</dt>
                    <dd class="mt-1 text-sm text-slate-800">{{ $document->uploadedBy?->name ?? 'Tidak diketahui' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Keterangan</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $document->description ?: 'Tidak ada keterangan tambahan.' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Berkas</dt>
                    <dd class="mt-1">
                        <a href="{{ route('admin.lpj.download', $document) }}" class="font-semibold text-green-800 hover:underline">{{ $document->original_file_name }} — Unduh PDF</a>
                    </dd>
                </div>
            </dl>
        </section>

        <section class="ipm-card p-6">
            <h2 class="font-heading text-lg font-bold text-slate-900">Catatan pemeriksaan</h2>
            @can('review', $document)
                <form method="POST" action="{{ route('admin.lpj.reviews.store', $document) }}" class="mt-4">
                    @csrf
                    <x-input-label for="note" value="Tambahkan catatan internal" />
                    <textarea id="note" name="note" rows="4" minlength="5" maxlength="5000" class="ipm-input mt-2" required>{{ old('note') }}</textarea>
                    <x-input-error :messages="$errors->get('note')" class="mt-2" />
                    <x-primary-button class="mt-3">Simpan catatan</x-primary-button>
                </form>
            @endcan
            <ol class="mt-5 space-y-4">
                @forelse ($document->reviews as $review)
                    <li class="border-l-2 border-green-200 pl-4">
                        <p class="whitespace-pre-line text-sm leading-6 text-slate-700">{{ $review->note }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $review->reviewer?->name ?? 'Akun dihapus' }} · {{ $review->created_at->format('d/m/Y H:i') }}</p>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada catatan pemeriksaan.</li>
                @endforelse
            </ol>
        </section>
    </div>
</x-app-layout>
