<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Area peserta</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Status registrasi</h1>
        </div>
    </x-slot>

    <section class="ipm-card p-6 sm:p-8">
        @if ($participant->verification_status === \App\Enums\VerificationStatus::Pending)
            <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">Menunggu verifikasi</span>
            <h2 class="mt-4 font-heading text-xl font-bold text-slate-900">Registrasi Anda sedang ditinjau</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Administrator akan memeriksa data registrasi. Anda akan dapat mengakses layanan peserta setelah akun disetujui.</p>
        @elseif ($participant->verification_status === \App\Enums\VerificationStatus::Rejected)
            <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-900">Perlu perbaikan</span>
            <h2 class="mt-4 font-heading text-xl font-bold text-slate-900">Registrasi perlu diperbaiki</h2>
            <p class="mt-2 text-sm font-semibold text-slate-700">Alasan dari administrator:</p>
            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $participant->rejection_reason }}</p>
            <a href="{{ route('participant.registration.edit') }}" class="ipm-button mt-5">Perbaiki dan kirim ulang</a>
        @else
            <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-800">Status belum tersedia</span>
            <h2 class="mt-4 font-heading text-xl font-bold text-slate-900">Hubungi administrator</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Status registrasi akun ini belum tercatat. Silakan hubungi administrator untuk bantuan.</p>
        @endif
    </section>

    <section class="ipm-card mt-6 p-6">
        <h2 class="font-heading text-lg font-bold text-slate-900">Riwayat verifikasi</h2>
        <ol class="mt-4 space-y-4">
            @forelse ($histories as $history)
                <li class="border-l-2 border-green-200 pl-4">
                    <p class="text-sm font-semibold text-slate-900">
                        {{ $history->from_status?->label() ?? 'Registrasi dibuat' }} → {{ $history->to_status->label() }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">{{ $history->created_at->format('d/m/Y H:i') }}</p>
                    @if ($history->reason)
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $history->reason }}</p>
                    @endif
                    @if ($history->changedBy && $history->changed_by !== $participant->id)
                        <p class="mt-1 text-xs text-slate-500">Diproses oleh {{ $history->changedBy->name }}</p>
                    @endif
                </li>
            @empty
                <li class="text-sm text-slate-500">Belum ada riwayat perubahan status.</li>
            @endforelse
        </ol>
    </section>
</x-app-layout>
