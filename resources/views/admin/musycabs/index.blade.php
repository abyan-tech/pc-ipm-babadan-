<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-green-800">Penyelenggaraan MUSYCAB</p>
                <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Data MUSYCAB</h1>
            </div>
            <a href="{{ route('admin.musycabs.create') }}" class="ipm-button">Tambah MUSYCAB</a>
        </div>
    </x-slot>

    <section class="ipm-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 sm:px-6">Kegiatan</th>
                        <th scope="col" class="px-4 py-3">Periode</th>
                        <th scope="col" class="px-4 py-3">Tanggal</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Data terkait</th>
                        <th scope="col" class="px-4 py-3 sm:px-6">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($musycabs as $musycab)
                        @php($hasStartedElection = $musycab->elections()->whereIn('status', ['open', 'closed'])->exists())
                        <tr>
                            <td class="min-w-56 px-4 py-4 sm:px-6">
                                <p class="font-semibold text-slate-900">{{ $musycab->name }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $musycab->venue ?: 'Tempat belum ditentukan' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-700">{{ $musycab->period->name }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-700">
                                {{ $musycab->starts_at?->format('d/m/Y') ?: '—' }}
                                @if ($musycab->ends_at && $musycab->ends_at->ne($musycab->starts_at))
                                    – {{ $musycab->ends_at->format('d/m/Y') }}
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">{{ $musycab->status->label() }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-700">{{ $musycab->candidates_count }} kandidat · {{ $musycab->elections_count }} pemilihan</td>
                            <td class="min-w-72 px-4 py-4 sm:px-6">
                                <div class="flex flex-wrap gap-2">
                                    @if (auth()->user()->hasPermission('candidates.manage'))
                                        <a href="{{ route('admin.musycabs.candidates.show', $musycab) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Kandidat</a>
                                    @endif
                                    @if ($musycab->elections_count > 0 && auth()->user()->hasPermission('elections.manage'))
                                        <a href="{{ route('admin.elections.index') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Pemilihan</a>
                                    @endif
                                    @if ($musycab->period->status !== \App\Enums\PeriodStatus::Archived && ! $hasStartedElection)
                                        <a href="{{ route('admin.musycabs.edit', $musycab) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Ubah</a>
                                        <form method="POST" action="{{ route('admin.musycabs.destroy', $musycab) }}" onsubmit="return confirm('Hapus data MUSYCAB dan seluruh data draft terkait?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                        </form>
                                    @elseif ($hasStartedElection)
                                        <p class="text-xs text-amber-700">Terkunci karena pemilihan sudah dimulai.</p>
                                    @else
                                        <p class="text-xs text-slate-500">Periode arsip hanya dapat dilihat.</p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">Belum ada data MUSYCAB.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($musycabs->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">{{ $musycabs->links() }}</div>
        @endif
    </section>
</x-app-layout>
