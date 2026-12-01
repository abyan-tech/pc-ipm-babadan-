<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Penyelenggaraan MUSYCAB</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Kelola kandidat</h1>
        </div>
    </x-slot>

    <section class="grid gap-4">
        @forelse ($musycabs as $musycab)
            <article class="ipm-card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-green-800">{{ $musycab->period->name }}</p>
                    <h2 class="mt-1 font-heading text-lg font-bold text-slate-900">{{ $musycab->name }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $musycab->candidates_count }} kandidat terdaftar</p>
                </div>
                <a href="{{ route('admin.musycabs.candidates.show', $musycab) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">Kelola kandidat</a>
            </article>
        @empty
            <div class="ipm-card p-8 text-center">
                <h2 class="font-heading text-lg font-bold text-slate-900">Belum ada data MUSYCAB</h2>
                <p class="mt-2 text-sm text-slate-600">Buat data kegiatan MUSYCAB terlebih dahulu.</p>
            </div>
        @endforelse
    </section>
    @if ($musycabs->hasPages())
        <div class="mt-6">{{ $musycabs->links() }}</div>
    @endif
</x-app-layout>
