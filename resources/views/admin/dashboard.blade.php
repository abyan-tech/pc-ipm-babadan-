<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Area administrator</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Dashboard</h1>
        </div>
    </x-slot>

    <section class="ipm-card p-6 sm:p-8">
        <p class="text-sm font-semibold text-green-800">Selamat datang, {{ auth()->user()->name }}</p>
        <h2 class="mt-2 font-heading text-xl font-bold text-slate-900">Ringkasan administrasi</h2>
        <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-600">
            Kelola portal sesuai peran dan izin yang diberikan kepada akun Anda.
        </p>
    </section>

    @if (! is_null($pendingParticipantCount))
        <section class="ipm-card mt-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-green-800">Verifikasi peserta</p>
                <p class="mt-1 text-sm text-slate-600">{{ $pendingParticipantCount }} registrasi menunggu pemeriksaan.</p>
            </div>
            <a href="{{ route('admin.participants.index', ['status' => 'pending']) }}" class="ipm-button">Periksa registrasi</a>
        </section>
    @endif
</x-app-layout>
