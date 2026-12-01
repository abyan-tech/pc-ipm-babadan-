<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-green-800">Administrasi peserta</p>
                <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Detail verifikasi</h1>
            </div>
            <a href="{{ route('admin.participants.index') }}" class="text-sm font-semibold text-green-800 hover:underline">Kembali ke daftar</a>
        </div>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
        <section class="ipm-card p-6">
            <div class="flex items-start gap-4">
                @if ($participant->profile_photo_path)
                    <img src="{{ route('admin.participants.photo', $participant) }}" alt="Foto profil {{ $participant->name }}" class="h-20 w-20 rounded-full object-cover">
                @else
                    <div class="flex h-20 w-20 items-center justify-center rounded-full bg-green-100 text-sm font-bold text-green-900" aria-hidden="true">IPM</div>
                @endif
                <div>
                    <h2 class="font-heading text-xl font-bold text-slate-900">{{ $participant->name }}</h2>
                    <span @class(['mt-2 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-amber-100 text-amber-900' => $participant->verification_status === \App\Enums\VerificationStatus::Pending, 'bg-green-100 text-green-900' => $participant->verification_status === \App\Enums\VerificationStatus::Approved, 'bg-red-100 text-red-900' => $participant->verification_status === \App\Enums\VerificationStatus::Rejected])>
                        {{ $participant->verification_status?->label() ?? 'Status belum tersedia' }}
                    </span>
                </div>
            </div>

            <dl class="mt-6 grid gap-4 sm:grid-cols-2">
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt><dd class="mt-1 break-all text-sm text-slate-800">{{ $participant->email }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">WhatsApp</dt><dd class="mt-1 text-sm text-slate-800">{{ $participant->whatsapp }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">NIA / identitas organisasi</dt><dd class="mt-1 text-sm text-slate-800">{{ $participant->identity_number ?: 'Belum diisi' }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Asal ranting / sekolah</dt><dd class="mt-1 text-sm text-slate-800">{{ $participant->origin_name }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal registrasi</dt><dd class="mt-1 text-sm text-slate-800">{{ $participant->created_at->format('d/m/Y H:i') }}</dd></div>
            </dl>

            @if (! $participant->identity_number)
                <div class="mt-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900">
                    Peserta belum mengisi NIA. Lakukan verifikasi manual dan minta informasi atau dokumen pendukung bila diperlukan.
                </div>
            @endif

            @if ($participant->verification_status === \App\Enums\VerificationStatus::Pending && auth()->user()->hasPermission('participants.verify'))
                <div class="mt-6 grid gap-4 border-t border-slate-200 pt-6 sm:grid-cols-2">
                    <form method="POST" action="{{ route('admin.participants.approve', $participant) }}" onsubmit="return confirm('Setujui registrasi peserta ini?');">
                        @csrf
                        <x-primary-button class="w-full justify-center">Setujui peserta</x-primary-button>
                    </form>
                    <form method="POST" action="{{ route('admin.participants.reject', $participant) }}" class="sm:col-span-2">
                        @csrf
                        <x-input-label for="reason" value="Alasan penolakan (wajib, jelaskan perbaikan yang diperlukan)" />
                        <textarea id="reason" name="reason" rows="3" minlength="10" maxlength="2000" class="ipm-input mt-2" required>{{ old('reason') }}</textarea>
                        <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                        <button type="submit" class="mt-3 rounded-lg border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50">Tolak dan kirim alasan</button>
                    </form>
                </div>
            @elseif ($participant->verification_status === \App\Enums\VerificationStatus::Rejected && $participant->rejection_reason)
                <div class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4">
                    <p class="text-sm font-semibold text-red-900">Alasan penolakan terakhir</p>
                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-red-800">{{ $participant->rejection_reason }}</p>
                </div>
            @endif
        </section>

        <section class="ipm-card p-6">
            <h2 class="font-heading text-lg font-bold text-slate-900">Riwayat status</h2>
            <ol class="mt-4 space-y-4">
                @forelse ($histories as $history)
                    <li class="border-l-2 border-green-200 pl-4">
                        <p class="text-sm font-semibold text-slate-900">{{ $history->from_status?->label() ?? 'Registrasi dibuat' }} → {{ $history->to_status->label() }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $history->created_at->format('d/m/Y H:i') }}</p>
                        @if ($history->changedBy)
                            <p class="mt-1 text-xs text-slate-500">Oleh {{ $history->changedBy->name }}</p>
                        @endif
                        @if ($history->reason)
                            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $history->reason }}</p>
                        @endif
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada riwayat perubahan status.</li>
                @endforelse
            </ol>
        </section>
    </div>
</x-app-layout>
