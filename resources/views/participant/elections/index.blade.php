<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Area peserta terverifikasi</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Pemilihan formatur</h1>
            <p class="mt-2 text-sm text-slate-600">Setiap peserta dapat mengirim satu suara final saat pemilihan dibuka.</p>
        </div>
    </x-slot>

    <section class="grid gap-4">
        @forelse ($elections as $election)
            <article class="ipm-card p-5 sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-green-800">{{ $election->musycab->name }} · {{ $election->musycab->period->name }}</p>
                        <h2 class="mt-2 font-heading text-lg font-bold text-slate-900">{{ $election->name }}</h2>
                        @if ($election->status === \App\Enums\ElectionStatus::Open)
                            <p class="mt-1 text-sm text-slate-600">{{ $election->has_voted ? 'Suara Anda sudah tercatat.' : 'Pemilihan sedang dibuka.' }}</p>
                        @else
                            <p class="mt-1 text-sm text-slate-600">Pemilihan ditutup · Hasil telah dipublikasikan.</p>
                        @endif
                    </div>
                    <a href="{{ $election->status === \App\Enums\ElectionStatus::Open ? route('participant.elections.show', $election) : route('participant.elections.results', $election) }}" class="inline-flex items-center justify-center rounded-lg bg-[#007A3D] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#004D26]">
                        {{ $election->status === \App\Enums\ElectionStatus::Open ? ($election->has_voted ? 'Lihat status suara' : 'Buka surat suara') : 'Lihat hasil' }}
                    </a>
                </div>
            </article>
        @empty
            <div class="ipm-card p-8 text-center">
                <h2 class="font-heading text-lg font-bold text-slate-900">Belum ada pemilihan aktif</h2>
                <p class="mt-2 text-sm text-slate-600">Pemilihan akan muncul ketika dibuka oleh penyelenggara. Hasil tersedia setelah ditutup dan dipublikasikan.</p>
            </div>
        @endforelse
    </section>
    @if ($elections->hasPages())
        <div class="mt-6">{{ $elections->links() }}</div>
    @endif
</x-app-layout>
