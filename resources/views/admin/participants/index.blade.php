<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Administrasi peserta</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Verifikasi peserta</h1>
        </div>
    </x-slot>

    <section class="ipm-card mb-6 p-4">
        <form method="GET" action="{{ route('admin.participants.index') }}" class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <div>
                <x-input-label for="q" value="Cari nama atau email" />
                <x-text-input id="q" name="q" class="mt-2" :value="$search" maxlength="100" />
            </div>
            <div>
                <x-input-label for="status" value="Status registrasi" />
                <select id="status" name="status" class="ipm-input mt-2">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>{{ $status->label() }}</option>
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
                        <th class="px-4 py-3 sm:px-6">Peserta</th>
                        <th class="px-4 py-3">Kontak</th>
                        <th class="px-4 py-3">Identitas</th>
                        <th class="px-4 py-3">Asal</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 sm:px-6">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($participants as $participant)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-4 sm:px-6">
                                <p class="font-semibold text-slate-900">{{ $participant->name }}</p>
                                <p class="text-xs text-slate-500">{{ $participant->email }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ $participant->whatsapp }}</td>
                            <td class="px-4 py-4 text-slate-600">{{ $participant->identity_number ?: 'Belum diisi' }}</td>
                            <td class="px-4 py-4 text-slate-600">{{ $participant->origin_name }}</td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-amber-100 text-amber-900' => $participant->verification_status === \App\Enums\VerificationStatus::Pending, 'bg-green-100 text-green-900' => $participant->verification_status === \App\Enums\VerificationStatus::Approved, 'bg-red-100 text-red-900' => $participant->verification_status === \App\Enums\VerificationStatus::Rejected])>
                                    {{ $participant->verification_status?->label() ?? 'Status belum tersedia' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 sm:px-6">
                                <a href="{{ route('admin.participants.show', $participant) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Periksa</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-slate-600">Tidak ada peserta yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($participants->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">{{ $participants->links() }}</div>
        @endif
    </section>
</x-app-layout>
