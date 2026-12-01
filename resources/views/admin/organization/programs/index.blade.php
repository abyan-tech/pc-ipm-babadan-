<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-green-800">Organisasi</p>
                <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Program kerja</h1>
            </div>
            <a href="{{ route('admin.programs.create') }}" class="ipm-button">Tambah program</a>
        </div>
    </x-slot>

    <section class="ipm-card mb-6 p-4">
        <form method="GET" action="{{ route('admin.programs.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="sm:min-w-72">
                <x-input-label for="period_id" value="Filter periode" />
                <select id="period_id" name="period_id" class="ipm-input mt-2">
                    <option value="">Semua periode</option>
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}" @selected($selectedPeriodId === $period->id)>{{ $period->name }}</option>
                    @endforeach
                </select>
            </div>
            <x-primary-button>Filter</x-primary-button>
        </form>
    </section>

    <section class="ipm-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 sm:px-6">Program kerja</th>
                        <th class="px-4 py-3">Bidang / periode</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Publikasi</th>
                        <th class="px-4 py-3 sm:px-6">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($programs as $program)
                        <tr>
                            <td class="min-w-64 px-4 py-4 sm:px-6">
                                <p class="font-semibold text-slate-900">{{ $program->name }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $program->status->label() }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">{{ $program->bidang->name }}<span class="block text-xs">{{ $program->period->name }}</span></td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ $program->date->translatedFormat('j M Y') }}</td>
                            <td class="px-4 py-4">
                                <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-green-100 text-green-900' => $program->published, 'bg-slate-100 text-slate-700' => ! $program->published])>{{ $program->published ? 'Dipublikasikan' : 'Draft' }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 sm:px-6">
                                @if (! $program->period->isArchived())
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.programs.edit', $program) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Ubah</a>
                                        <form method="POST" action="{{ route('admin.programs.destroy', $program) }}" onsubmit="return confirm('Hapus program kerja ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-500">Periode arsip terkunci</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-slate-600">Belum ada program kerja.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($programs->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">{{ $programs->links() }}</div>
        @endif
    </section>
</x-app-layout>
