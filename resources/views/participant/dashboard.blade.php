<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Area peserta</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Dashboard Peserta</h1>
        </div>
    </x-slot>

    <section class="ipm-card p-6 sm:p-8">
        <p class="text-sm font-semibold text-green-800">Selamat datang, {{ auth()->user()->name }}</p>
        <h2 class="mt-2 font-heading text-xl font-bold text-slate-900">Akun Anda telah terverifikasi</h2>
        <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-600">
            Anda dapat mengakses dokumen LPJ yang telah diterbitkan dan mengikuti pemilihan yang sedang dibuka.
        </p>
        <div class="mt-5 flex flex-wrap gap-3">
            <a href="{{ route('participant.lpj.index') }}" class="ipm-button">Buka dokumen LPJ</a>
            <a href="{{ route('participant.elections.index') }}" class="inline-flex items-center justify-center rounded-lg border border-green-700 px-4 py-2.5 text-sm font-semibold text-green-800 hover:bg-green-50">Buka pemilihan</a>
        </div>
    </section>
</x-app-layout>
