<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-green-800">{{ $election->musycab->name }} · {{ $election->musycab->period->name }}</p>
                <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Rekap hasil · {{ $election->name }}</h1>
            </div>
            <a href="{{ route('admin.elections.index') }}" class="text-sm font-semibold text-green-800 hover:underline">Kembali ke daftar</a>
        </div>
    </x-slot>

    @if (! $published)
        <div class="mb-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Rekap ini hanya terlihat oleh operator berizin. Peserta belum dapat melihat hasil sampai dipublikasikan.</div>
    @else
        <div class="mb-5 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-900">Hasil dipublikasikan pada {{ $election->results_published_at->format('d/m/Y H:i') }}.</div>
    @endif

    <section class="ipm-card overflow-hidden">
        <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
            <h2 class="font-heading text-base font-bold text-slate-900">Perolehan suara</h2>
            <p class="mt-1 text-sm text-slate-600">Total suara masuk: {{ $election->ballots()->count() }}. Tabel ini tidak mengungkap pilihan peserta.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr><th scope="col" class="px-4 py-3 sm:px-6">Kandidat</th><th scope="col" class="px-4 py-3">Asal</th><th scope="col" class="px-4 py-3">Suara</th><th scope="col" class="px-4 py-3">Status hasil</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($tally['candidates'] as $candidate)
                        @php
                            $isWinner = $tally['winners']->contains('id', $candidate->id);
                            $isTie = $tally['tie_requires_resolution']
                                && $tally['tie_candidates']->contains('id', $candidate->id);
                        @endphp
                        <tr>
                            <td class="px-4 py-4 font-semibold text-slate-900 sm:px-6">{{ $candidate->candidate_number ? $candidate->candidate_number.'. ' : '' }}{{ $candidate->name }}</td>
                            <td class="px-4 py-4 text-slate-700">{{ $candidate->origin_name }}</td>
                            <td class="px-4 py-4 font-semibold text-slate-900">{{ $candidate->vote_count }}</td>
                            <td class="px-4 py-4">
                                @if ($isWinner)
                                    <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-900">Terpilih</span>
                                @elseif ($isTie)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-900">Seri pada batas kursi</span>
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

    @if ($tally['tie_requires_resolution'])
        <section class="ipm-card mt-6 border-amber-200 p-5 sm:p-6">
            <h2 class="font-heading text-lg font-bold text-amber-950">Keputusan superadmin diperlukan</h2>
            <p class="mt-2 text-sm leading-6 text-amber-900">Ada {{ $tally['seats_to_resolve'] }} kursi yang perlu diputuskan dari kandidat seri. Superadmin wajib memilih jumlah kandidat yang tepat dan mencatat alasan.</p>
            @if (auth()->user()->hasRole(\App\Enums\UserRole::Superadmin))
                <form method="POST" action="{{ route('admin.elections.resolve-tie', $election) }}" class="mt-5 space-y-4">
                    @csrf
                    <fieldset>
                        <legend class="text-sm font-semibold text-slate-800">Pilih tepat {{ $tally['seats_to_resolve'] }} kandidat</legend>
                        <div class="mt-2 space-y-2">
                            @foreach ($tally['tie_candidates'] as $candidate)
                                <label class="flex items-center gap-3 rounded-lg border border-slate-200 p-3">
                                    <input type="checkbox" name="candidate_ids[]" value="{{ $candidate->id }}" class="rounded border-slate-300 text-green-700 focus:ring-green-700">
                                    <span class="text-sm font-semibold text-slate-800">{{ $candidate->candidate_number ? $candidate->candidate_number.'. ' : '' }}{{ $candidate->name }} ({{ $candidate->vote_count }} suara)</span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('candidate_ids')" class="mt-2" />
                    </fieldset>
                    <div>
                        <x-input-label for="reason" value="Alasan keputusan (wajib)" />
                        <textarea id="reason" name="reason" rows="4" minlength="10" maxlength="5000" class="ipm-input mt-2" required>{{ old('reason') }}</textarea>
                        <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                    </div>
                    <x-primary-button>Catat keputusan seri</x-primary-button>
                </form>
            @else
                <p class="mt-3 text-sm text-slate-700">Hanya superadmin yang dapat menentukan hasil seri.</p>
            @endif
        </section>
    @elseif ($tally['resolution'])
        <section class="ipm-card mt-6 p-5 sm:p-6">
            <h2 class="font-heading text-lg font-bold text-slate-900">Keputusan seri tercatat</h2>
            <p class="mt-2 text-sm text-slate-700">{{ $tally['resolution']->reason }}</p>
            <p class="mt-1 text-xs text-slate-500">Diputuskan oleh {{ $tally['resolution']->resolvedBy?->name ?? 'superadmin' }} · {{ $tally['resolution']->created_at->format('d/m/Y H:i') }}</p>
        </section>
    @endif

    @if (! $published && ! $tally['tie_requires_resolution'])
        <form method="POST" action="{{ route('admin.elections.publish', $election) }}" class="mt-6" onsubmit="return confirm('Publikasikan hasil agregat kepada seluruh peserta terverifikasi?');">
            @csrf
            <x-primary-button>Publikasikan hasil kepada peserta</x-primary-button>
        </form>
    @endif
</x-app-layout>
