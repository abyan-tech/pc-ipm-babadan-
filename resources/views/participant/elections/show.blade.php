<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">{{ $election->musycab->name }} · {{ $election->musycab->period->name }}</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">{{ $election->name }}</h1>
        </div>
    </x-slot>

    @if ($hasVoted)
        <section class="ipm-card p-6 sm:p-8">
            <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-900">Suara tercatat</span>
            <h2 class="mt-4 font-heading text-xl font-bold text-slate-900">Terima kasih telah berpartisipasi</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Suara final Anda sudah tersimpan. Pilihan tidak dapat diubah dan hasil akan terlihat setelah pemilihan ditutup serta dipublikasikan.</p>
            <a href="{{ route('participant.elections.index') }}" class="mt-5 inline-block text-sm font-semibold text-green-800 hover:underline">Kembali ke daftar pemilihan</a>
        </section>
    @else
        <section class="ipm-card p-5 sm:p-8">
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900">
                Pilih maksimal {{ $election->max_selections }} kandidat dari daftar. Setelah dikirim, suara bersifat final dan tidak dapat diubah.
            </div>
            <form method="POST" action="{{ route('participant.elections.vote', $election) }}" class="mt-6 space-y-5" onsubmit="return confirm('Kirim suara final? Pilihan tidak dapat diubah setelah dikirim.');">
                @csrf
                <fieldset class="space-y-3">
                    <legend class="font-heading text-lg font-bold text-slate-900">Kandidat formatur</legend>
                    <x-input-error :messages="$errors->get('candidate_ids')" class="mt-2" />
                    @foreach ($election->candidates as $candidate)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 hover:border-green-500 hover:bg-green-50/40">
                            <input type="checkbox" name="candidate_ids[]" value="{{ $candidate->id }}" class="mt-1 rounded border-slate-300 text-green-700 focus:ring-green-700">
                            <span>
                                <span class="block font-semibold text-slate-900">{{ $candidate->candidate_number ? $candidate->candidate_number.'. ' : '' }}{{ $candidate->name }}</span>
                                <span class="mt-1 block text-sm text-slate-600">{{ $candidate->origin_name }}</span>
                                @if ($candidate->biography)
                                    <span class="mt-2 block whitespace-pre-line text-sm leading-6 text-slate-500">{{ $candidate->biography }}</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </fieldset>
                <x-primary-button>Kirim suara final</x-primary-button>
            </form>
        </section>
    @endif
</x-app-layout>
