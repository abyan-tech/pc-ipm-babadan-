<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-green-800">{{ $musycab->period->name }}</p>
                <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Kandidat · {{ $musycab->name }}</h1>
            </div>
            @if ($editable)
                <a href="{{ route('admin.musycabs.candidates.create', $musycab) }}" class="ipm-button">Tambah kandidat</a>
            @endif
        </div>
    </x-slot>

    @unless ($editable)
        <div class="mb-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Kandidat dikunci setelah pemilihan dimulai atau periode masuk arsip.</div>
    @endunless
    <section class="grid gap-4">
        @forelse ($candidates as $candidate)
            <article class="ipm-card flex flex-col gap-4 p-5 sm:flex-row sm:items-start sm:justify-between sm:p-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-green-800">Nomor {{ $candidate->candidate_number ?: 'belum ditentukan' }}</p>
                    <h2 class="mt-1 font-heading text-lg font-bold text-slate-900">{{ $candidate->name }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $candidate->origin_name }}</p>
                    @if ($candidate->biography)
                        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $candidate->biography }}</p>
                    @endif
                </div>
                @if ($editable)
                    <div class="flex shrink-0 gap-2">
                        <a href="{{ route('admin.musycabs.candidates.edit', [$musycab, $candidate]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700">Ubah</a>
                        <form method="POST" action="{{ route('admin.musycabs.candidates.destroy', [$musycab, $candidate]) }}" onsubmit="return confirm('Hapus kandidat ini dari MUSYCAB?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-sm font-semibold text-red-700">Hapus</button>
                        </form>
                    </div>
                @endif
            </article>
        @empty
            <div class="ipm-card p-8 text-center">
                <h2 class="font-heading text-lg font-bold text-slate-900">Belum ada kandidat</h2>
                <p class="mt-2 text-sm text-slate-600">Data kandidat belum ditambahkan.</p>
            </div>
        @endforelse
    </section>
</x-app-layout>
