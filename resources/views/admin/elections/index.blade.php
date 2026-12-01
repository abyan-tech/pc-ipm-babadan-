<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-green-800">Penyelenggaraan MUSYCAB</p>
                <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Pemilihan formatur</h1>
            </div>
            @if (auth()->user()->hasPermission('elections.manage'))
                <a href="{{ route('admin.elections.create') }}" class="ipm-button">Buat pemilihan</a>
            @endif
        </div>
    </x-slot>

    <section class="ipm-card overflow-hidden">
        <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
            <p class="text-sm text-slate-600">Suara peserta bersifat final. Rekap suara hanya tersedia setelah pemilihan ditutup; rincian pilihan per peserta hanya dapat dibuka superadmin.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 sm:px-6">Pemilihan</th>
                        <th scope="col" class="px-4 py-3">MUSYCAB / periode</th>
                        <th scope="col" class="px-4 py-3">Aturan</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($elections as $election)
                        <tr>
                            <td class="min-w-52 px-4 py-4 sm:px-6">
                                <p class="font-semibold text-slate-900">{{ $election->name }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $election->candidates_count }} kandidat
                                    @if ($election->status === \App\Enums\ElectionStatus::Closed)
                                        · {{ $election->ballots_count }} suara masuk
                                    @endif
                                </p>
                            </td>
                            <td class="min-w-52 px-4 py-4 text-slate-700">
                                {{ $election->musycab->name }}
                                <p class="mt-1 text-xs text-slate-500">{{ $election->musycab->period->name }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-700">
                                Maks. {{ $election->max_selections }} pilihan · {{ $election->winner_count }} formatur
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-amber-100 text-amber-900' => $election->status === \App\Enums\ElectionStatus::Draft, 'bg-green-100 text-green-900' => $election->status === \App\Enums\ElectionStatus::Open, 'bg-slate-100 text-slate-800' => $election->status === \App\Enums\ElectionStatus::Closed])>{{ $election->status->label() }}</span>
                                @if ($election->results_published_at)
                                    <p class="mt-1 text-xs font-semibold text-green-800">Hasil dipublikasikan</p>
                                @endif
                            </td>
                            <td class="min-w-64 px-4 py-4">
                                <div class="flex flex-wrap gap-2">
                                    @if ($election->status === \App\Enums\ElectionStatus::Draft)
                                        @if (auth()->user()->hasPermission('elections.manage'))
                                            <a href="{{ route('admin.elections.edit', $election) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700">Ubah</a>
                                            <form method="POST" action="{{ route('admin.elections.open', $election) }}" onsubmit="return confirm('Buka pemilihan ini? Peserta terverifikasi akan dapat memberikan satu suara final.');">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-[#007A3D] px-3 py-1.5 text-xs font-semibold text-white">Buka</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.elections.destroy', $election) }}" onsubmit="return confirm('Hapus pemilihan draft ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700">Hapus</button>
                                            </form>
                                        @endif
                                    @elseif ($election->status === \App\Enums\ElectionStatus::Open)
                                        @if (auth()->user()->hasPermission('elections.manage'))
                                            <form method="POST" action="{{ route('admin.elections.close', $election) }}" onsubmit="return confirm('Tutup pemilihan? Peserta tidak dapat mengirim suara lagi.');">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-red-700 px-3 py-1.5 text-xs font-semibold text-white">Tutup pemilihan</button>
                                            </form>
                                        @endif
                                    @else
                                        @if (auth()->user()->hasPermission('elections.results.view_aggregate'))
                                            <a href="{{ route('admin.elections.results', $election) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700">Rekap hasil</a>
                                        @endif
                                        @if (auth()->user()->hasRole(\App\Enums\UserRole::Superadmin) && auth()->user()->hasPermission('votes.view_details'))
                                            <a href="{{ route('admin.elections.votes', $election) }}" class="rounded-lg border border-amber-300 px-3 py-1.5 text-xs font-semibold text-amber-900">Rincian suara</a>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">Belum ada pemilihan formatur.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($elections->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">{{ $elections->links() }}</div>
        @endif
    </section>
</x-app-layout>
