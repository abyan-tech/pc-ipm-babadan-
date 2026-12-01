@extends('layouts.public')

@section('title', 'Program kerja')

@section('content')
    <section class="bg-[#FFFBEB] px-4 py-12 sm:px-6">
        <div class="mx-auto max-w-7xl">
            <p class="text-sm font-semibold text-green-800">Kegiatan organisasi</p>
            <h1 class="mt-2 font-heading text-3xl font-extrabold text-slate-900">Program kerja</h1>
            <form method="GET" action="{{ route('public.programs') }}" class="mt-6 flex flex-col gap-3 sm:max-w-xl sm:flex-row">
                <label for="period_id" class="sr-only">Pilih periode</label>
                <select id="period_id" name="period_id" class="ipm-input" onchange="this.form.submit()">
                    <option value="" @selected($period === null)>Semua periode</option>
                    @foreach ($periods as $availablePeriod)
                        <option value="{{ $availablePeriod->id }}" @selected($period?->id === $availablePeriod->id)>
                            {{ $availablePeriod->name }} ({{ $availablePeriod->start_year }}–{{ $availablePeriod->end_year }})
                        </option>
                    @endforeach
                </select>
                <noscript><button class="ipm-button" type="submit">Tampilkan</button></noscript>
            </form>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($programs as $program)
                <article class="ipm-card flex flex-col p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-green-800">{{ $program->period->name }} · {{ $program->bidang->name }}</span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $program->status->label() }}</span>
                    </div>
                    <h2 class="mt-3 font-heading text-xl font-bold text-slate-900">{{ $program->name }}</h2>
                    <p class="mt-2 text-xs text-slate-500">{{ $program->date->translatedFormat('j F Y') }}</p>
                    <p class="mt-4 whitespace-pre-line text-sm leading-7 text-slate-600">{{ $program->description }}</p>
                    @if ($program->goals)
                        <div class="mt-4 border-t border-slate-100 pt-4">
                            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-600">Tujuan</h3>
                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $program->goals }}</p>
                        </div>
                    @endif
                    @if ($program->documentation_path)
                        <a href="{{ route('public.programs.documentation', $program) }}" class="mt-5 inline-flex text-sm font-semibold text-green-800 hover:underline">Unduh dokumentasi</a>
                    @endif
                </article>
            @empty
                <div class="ipm-card p-6 md:col-span-2 xl:col-span-3">
                    <p class="font-semibold text-slate-800">Belum ada program kerja yang dipublikasikan.</p>
                    <p class="mt-1 text-sm text-slate-600">Program kerja akan tampil di sini setelah diterbitkan oleh pengelola.</p>
                </div>
            @endforelse
        </div>
        @if ($programs->hasPages())
            <div class="mt-6">{{ $programs->links() }}</div>
        @endif
    </section>
@endsection
