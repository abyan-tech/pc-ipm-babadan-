<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-green-800">Administrasi peserta</p>
                <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Dokumen LPJ</h1>
            </div>
            @can('create', \App\Models\LpjDocument::class)
                <a href="{{ route('admin.lpj.create') }}" class="ipm-button">Tambah dokumen LPJ</a>
            @endcan
        </div>
    </x-slot>

    <section class="ipm-card mb-6 p-4 sm:p-6">
        <form method="GET" action="{{ route('admin.lpj.index') }}" class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <div>
                <x-input-label for="period_id" value="Periode" />
                <select id="period_id" name="period_id" class="ipm-input mt-2">
                    <option value="">Semua periode</option>
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}" @selected((string) $selectedPeriodId === (string) $period->id)>{{ $period->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-input-label for="status" value="Status dokumen" />
                <select id="status" name="status" class="ipm-input mt-2">
                    <option value="">Semua status</option>
                    <option value="draft" @selected($selectedStatus === 'draft')>Draft</option>
                    <option value="published" @selected($selectedStatus === 'published')>Terbit</option>
                </select>
            </div>
            <div class="flex gap-2">
                <x-primary-button>Filter</x-primary-button>
                <a href="{{ route('admin.lpj.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Reset</a>
            </div>
        </form>
    </section>

    <section class="ipm-card overflow-hidden">
        <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
            <h2 class="font-heading text-base font-bold text-slate-900">Arsip laporan</h2>
            <p class="mt-1 text-sm text-slate-600">Hanya dokumen berstatus terbit yang dapat diakses peserta terverifikasi. Dokumen arsip periode lama tetap tersimpan.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 sm:px-6">Dokumen</th>
                        <th scope="col" class="px-4 py-3">Periode</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Diunggah oleh</th>
                        <th scope="col" class="px-4 py-3 sm:px-6">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($documents as $document)
                        <tr>
                            <td class="min-w-60 px-4 py-4 sm:px-6">
                                <a href="{{ route('admin.lpj.show', $document) }}" class="font-semibold text-green-800 hover:underline">{{ $document->title }}</a>
                                <p class="mt-1 text-xs text-slate-500">{{ $document->original_file_name }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-700">{{ $document->period->name }}</td>
                            <td class="px-4 py-4">
                                <span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-amber-100 text-amber-900' => $document->status === \App\Enums\LpjDocumentStatus::Draft, 'bg-green-100 text-green-900' => $document->status === \App\Enums\LpjDocumentStatus::Published])>
                                    {{ $document->status->label() }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ $document->uploadedBy?->name ?? 'Tidak diketahui' }}</td>
                            <td class="min-w-48 px-4 py-4 sm:px-6">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('admin.lpj.show', $document) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Detail</a>
                                    @can('update', $document)
                                        <a href="{{ route('admin.lpj.edit', $document) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Ubah</a>
                                    @endcan
                                    @can('delete', $document)
                                        <form method="POST" action="{{ route('admin.lpj.destroy', $document) }}" onsubmit="return confirm('Hapus dokumen LPJ ini secara permanen?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <p class="font-semibold text-slate-800">Belum ada dokumen LPJ.</p>
                                @can('create', \App\Models\LpjDocument::class)
                                    <p class="mt-1 text-sm text-slate-500">Tambahkan dokumen dan terbitkan setelah siap dibaca peserta.</p>
                                @else
                                    <p class="mt-1 text-sm text-slate-500">Dokumen akan tampil di sini setelah tersedia.</p>
                                @endcan
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($documents->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">{{ $documents->links() }}</div>
        @endif
    </section>
</x-app-layout>
