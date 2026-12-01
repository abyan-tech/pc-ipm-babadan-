<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Area peserta terverifikasi</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Dokumen LPJ</h1>
            <p class="mt-2 text-sm text-slate-600">Dokumen laporan pertanggungjawaban yang telah diterbitkan untuk peserta.</p>
        </div>
    </x-slot>

    <section class="grid gap-4">
        @forelse ($documents as $document)
            <article class="ipm-card p-5 sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-green-800">{{ $document->period->name }}</p>
                        <h2 class="mt-2 font-heading text-lg font-bold text-slate-900">{{ $document->title }}</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Periode {{ $document->period->start_year }}–{{ $document->period->end_year }}
                            @if ($document->published_at)
                                · Diterbitkan {{ $document->published_at->format('d/m/Y') }}
                            @endif
                        </p>
                        @if ($document->description)
                            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $document->description }}</p>
                        @endif
                    </div>
                    <a href="{{ route('participant.lpj.download', $document) }}" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-[#007A3D] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#004D26] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700">
                        Unduh PDF
                    </a>
                </div>
            </article>
        @empty
            <div class="ipm-card p-8 text-center">
                <h2 class="font-heading text-lg font-bold text-slate-900">Belum ada dokumen LPJ</h2>
                <p class="mt-2 text-sm text-slate-600">Dokumen yang telah diterbitkan akan tersedia di halaman ini.</p>
            </div>
        @endforelse
    </section>
    @if ($documents->hasPages())
        <div class="mt-6">{{ $documents->links() }}</div>
    @endif
</x-app-layout>
