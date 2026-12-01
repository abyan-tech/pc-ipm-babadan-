<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-amber-800">Akses khusus superadmin</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Rincian suara · {{ $election->name }}</h1>
            <p class="mt-2 text-sm text-slate-600">Pilihan setiap peserta bersifat rahasia dari admin/operator dan hanya ditampilkan pada halaman khusus ini.</p>
        </div>
    </x-slot>

    <section class="ipm-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr><th scope="col" class="px-4 py-3 sm:px-6">Peserta</th><th scope="col" class="px-4 py-3">Waktu suara</th><th scope="col" class="px-4 py-3 sm:px-6">Pilihan kandidat</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($ballots as $ballot)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-4 font-semibold text-slate-900 sm:px-6">{{ $ballot->participant->name }}<span class="mt-1 block text-xs font-normal text-slate-500">{{ $ballot->participant->email }}</span></td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-700">{{ $ballot->cast_at->format('d/m/Y H:i:s') }}</td>
                            <td class="min-w-64 px-4 py-4 text-slate-700">
                                {{ $ballot->choices->map(fn ($choice) => $choice->electionCandidate?->candidate?->name)->filter()->join(', ') }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-6 py-12 text-center text-sm text-slate-500">Belum ada suara masuk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($ballots->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">{{ $ballots->links() }}</div>
        @endif
    </section>
</x-app-layout>
