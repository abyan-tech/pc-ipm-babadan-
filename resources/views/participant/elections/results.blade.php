<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">{{ $election->musycab->name }} · {{ $election->musycab->period->name }}</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Hasil · {{ $election->name }}</h1>
            <p class="mt-2 text-sm text-slate-600">Hasil agregat dipublikasikan {{ $election->results_published_at->format('d/m/Y H:i') }}.</p>
        </div>
    </x-slot>

    <section class="ipm-card overflow-hidden">
        <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
            <h2 class="font-heading text-base font-bold text-slate-900">Perolehan suara</h2>
            <p class="mt-1 text-sm text-slate-600">Hasil menunjukkan jumlah suara per kandidat; rincian pilihan peserta tidak ditampilkan.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr><th scope="col" class="px-4 py-3 sm:px-6">Kandidat</th><th scope="col" class="px-4 py-3">Asal</th><th scope="col" class="px-4 py-3">Suara</th><th scope="col" class="px-4 py-3">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($tally['candidates'] as $candidate)
                        <tr>
                            <td class="px-4 py-4 font-semibold text-slate-900 sm:px-6">{{ $candidate->candidate_number ? $candidate->candidate_number.'. ' : '' }}{{ $candidate->name }}</td>
                            <td class="px-4 py-4 text-slate-700">{{ $candidate->origin_name }}</td>
                            <td class="px-4 py-4 font-semibold text-slate-900">{{ $candidate->vote_count }}</td>
                            <td class="px-4 py-4">
                                @if ($tally['winners']->contains('id', $candidate->id))
                                    <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-900">Terpilih</span>
                                @else
                                    <span class="text-xs text-slate-500">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
