<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-green-800">Administrasi organisasi</p>
                <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Periode Kepengurusan</h1>
            </div>
            <a href="{{ route('admin.periods.create') }}" class="ipm-button">Tambah periode</a>
        </div>
    </x-slot>

    <section class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <article class="ipm-card p-4">
            <p class="text-sm text-slate-600">Total periode</p>
            <p class="mt-1 font-heading text-2xl font-bold text-slate-900">{{ $totalCount }}</p>
        </article>
        <article class="ipm-card border-yellow-200 bg-[#FFFBEB] p-4">
            <p class="text-sm text-slate-600">Aktif</p>
            <p class="mt-1 font-heading text-2xl font-bold text-slate-900">{{ $activeCount }}</p>
        </article>
        <article class="ipm-card p-4">
            <p class="text-sm text-slate-600">Draft</p>
            <p class="mt-1 font-heading text-2xl font-bold text-slate-900">{{ $draftCount }}</p>
        </article>
        <article class="ipm-card p-4">
            <p class="text-sm text-slate-600">Arsip</p>
            <p class="mt-1 font-heading text-2xl font-bold text-slate-900">{{ $archivedCount }}</p>
        </article>
    </section>

    <section class="ipm-card overflow-hidden">
        <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
            <h2 class="font-heading text-base font-bold text-slate-900">Daftar periode</h2>
            <p class="mt-1 text-sm text-slate-600">Periode aktif dapat dinonaktifkan ke arsip dan arsip dapat diaktifkan kembali. Penghapusan periode bersifat permanen, termasuk seluruh data organisasi dan media terkait.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 sm:px-6">Periode</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Tahun</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Deskripsi</th>
                        <th scope="col" class="px-4 py-3 sm:px-6">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($periods as $period)
                        <tr @class(['bg-[#FFFBEB]' => $period->status === \App\Enums\PeriodStatus::Active])>
                            <td class="min-w-52 px-4 py-4 font-semibold text-slate-900 sm:px-6">{{ $period->name }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-700">{{ $period->start_year }}–{{ $period->end_year }}</td>
                            <td class="px-4 py-4">
                                @php
                                    $badgeClass = match ($period->status) {
                                        \App\Enums\PeriodStatus::Active => 'bg-green-100 text-green-900',
                                        \App\Enums\PeriodStatus::Archived => 'bg-slate-100 text-slate-700',
                                        default => 'bg-amber-100 text-amber-900',
                                    };
                                    $statusLabel = match ($period->status) {
                                        \App\Enums\PeriodStatus::Active => 'Aktif',
                                        \App\Enums\PeriodStatus::Archived => 'Arsip',
                                        default => 'Draft',
                                    };
                                @endphp
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $badgeClass }}">{{ $statusLabel }}</span>
                            </td>
                            <td class="max-w-sm px-4 py-4 text-slate-600">
                                <span class="line-clamp-2">{{ $period->description ?: '—' }}</span>
                            </td>
                            <td class="min-w-64 px-4 py-4 sm:px-6">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($period->status !== \App\Enums\PeriodStatus::Archived)
                                        <a href="{{ route('admin.periods.edit', $period) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-700">
                                            Ubah
                                        </a>
                                    @endif
                                    @if ($period->status === \App\Enums\PeriodStatus::Draft)
                                        <form method="POST" action="{{ route('admin.periods.activate', $period) }}" onsubmit="return confirm('Aktifkan periode ini? Periode aktif sebelumnya akan otomatis menjadi arsip.');">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-[#007A3D] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#004D26] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700">
                                                Aktifkan
                                            </button>
                                        </form>
                                    @elseif ($period->status === \App\Enums\PeriodStatus::Archived)
                                        <form method="POST" action="{{ route('admin.periods.activate', $period) }}" onsubmit="return confirm('Buka kembali arsip ini sebagai periode aktif? Periode aktif saat ini akan otomatis menjadi arsip.');">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-[#007A3D] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#004D26] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700">
                                                Aktifkan kembali
                                            </button>
                                        </form>
                                    @endif
                                    @if ($period->status !== \App\Enums\PeriodStatus::Archived)
                                        <form method="POST" action="{{ route('admin.periods.archive', $period) }}" onsubmit="return confirm('Arsipkan periode ini? Data periode tidak akan dihapus.');">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-700">
                                                {{ $period->status === \App\Enums\PeriodStatus::Active ? 'Nonaktifkan' : 'Arsipkan' }}
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.periods.destroy', $period) }}" onsubmit="return confirm('HAPUS PERMANEN: seluruh bidang, anggota, program kerja, dokumen LPJ, data MUSYCAB, hasil pemilihan, foto, dan dokumen periode ini akan dihapus. Tindakan ini tidak dapat dibatalkan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-red-600">
                                            Hapus permanen
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <p class="font-semibold text-slate-800">Belum ada periode kepengurusan.</p>
                                <p class="mt-1 text-sm text-slate-500">Buat periode draft untuk mulai menyiapkan data.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($periods->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">
                {{ $periods->links() }}
            </div>
        @endif
    </section>
</x-app-layout>
