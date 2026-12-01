@extends('layouts.public')

@section('title', 'Beranda')

@section('content')
    <section class="bg-[#FFFBEB]">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[1.2fr_0.8fr] lg:items-center lg:py-28">
            <div>
                <span class="inline-flex rounded-full border border-yellow-300 bg-yellow-100 px-3 py-1 text-xs font-semibold text-slate-800">Portal resmi PC IPM Babadan</span>
                <h1 class="mt-6 max-w-3xl font-heading text-4xl font-extrabold leading-tight text-slate-900 sm:text-5xl">
                    {{ $settings?->organization_name ?? 'PC IPM Babadan' }}
                </h1>
                <p class="mt-5 max-w-2xl text-base leading-7 text-slate-600">
                    {{ $settings?->about ?: 'Informasi profil, struktur kepengurusan, dan program kerja ditampilkan di portal ini sesuai data yang dikelola organisasi.' }}
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('public.profile') }}" class="ipm-button">Tentang organisasi</a>
                    <a href="{{ route('public.structure') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-white">Lihat struktur</a>
                </div>
            </div>
            <div class="ipm-card bg-white p-6 sm:p-8">
                <p class="text-sm font-semibold text-green-800">Periode kepengurusan</p>
                @if ($activePeriod)
                    <h2 class="mt-2 font-heading text-xl font-bold text-slate-900">{{ $activePeriod->name }}</h2>
                    <p class="mt-2 text-sm text-slate-600">{{ $activePeriod->start_year }}–{{ $activePeriod->end_year }}</p>
                    @if ($activePeriod->description)
                        <p class="mt-4 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $activePeriod->description }}</p>
                    @endif
                @else
                    <h2 class="mt-2 font-heading text-xl font-bold text-slate-900">Belum ada periode aktif</h2>
                    <p class="mt-3 text-sm leading-6 text-slate-600">Informasi periode akan ditampilkan setelah periode kepengurusan diaktifkan oleh administrator.</p>
                @endif
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-green-800">Informasi publik</p>
                <h2 class="mt-1 font-heading text-2xl font-bold text-slate-900">Program kerja</h2>
            </div>
            <a href="{{ route('public.programs') }}" class="text-sm font-semibold text-green-800 hover:text-green-950">Lihat semua program kerja</a>
        </div>
        <div class="mt-6 grid gap-4 md:grid-cols-3">
            @forelse ($programs as $program)
                <article class="ipm-card p-5">
                    <p class="text-xs font-semibold text-green-800">{{ $program->period->name }} · {{ $program->bidang->name }}</p>
                    <h3 class="mt-2 font-heading text-lg font-bold text-slate-900">{{ $program->name }}</h3>
                    <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600">{{ $program->description }}</p>
                    <p class="mt-4 text-xs text-slate-500">{{ $program->date->translatedFormat('j F Y') }}</p>
                </article>
            @empty
                <div class="ipm-card p-6 md:col-span-3">
                    <p class="font-semibold text-slate-800">Belum ada program kerja yang dipublikasikan.</p>
                    <p class="mt-1 text-sm text-slate-600">Program kerja akan tampil di sini setelah diterbitkan oleh pengelola.</p>
                </div>
            @endforelse
        </div>
    </section>

    <section class="bg-slate-50 px-4 py-10 sm:px-6">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="max-w-3xl text-sm leading-6 text-slate-600">Layanan peserta dan fitur administrasi memerlukan akun yang sesuai. Pendaftaran peserta tersedia setelah alur verifikasi dibuka.</p>
            <a href="{{ route('login') }}" class="shrink-0 text-sm font-semibold text-green-800 hover:text-green-950">Masuk ke portal</a>
        </div>
    </section>
@endsection
