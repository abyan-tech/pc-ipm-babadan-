@extends('layouts.public')

@section('title', 'Struktur organisasi')

@section('content')
    <section class="bg-gradient-to-b from-[#FFFBEB] to-slate-50 px-4 py-12 sm:px-6 sm:py-16">
        <div class="mx-auto max-w-7xl">
            <p class="text-sm font-semibold text-green-800">Kepengurusan</p>
            <h1 class="mt-2 font-heading text-3xl font-extrabold text-slate-900 sm:text-4xl">Struktur organisasi</h1>
            <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-600">Kenali pengurus PC IPM Babadan dan susunan bidang pada setiap periode kepengurusan.</p>

            <form method="GET" action="{{ route('public.structure') }}" class="mt-6 flex flex-col gap-3 sm:max-w-xl sm:flex-row">
                <label for="period_id" class="sr-only">Pilih periode</label>
                <select id="period_id" name="period_id" class="ipm-input" onchange="this.form.submit()">
                    <option value="">Pilih periode aktif</option>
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

    <section class="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 sm:py-14">
        @if ($period)
            <div class="text-center">
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-green-800">Periode kepengurusan</p>
                <h2 class="mt-2 font-heading text-2xl font-bold text-slate-900">{{ $period->name }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $period->start_year }}–{{ $period->end_year }}</p>
                @if ($period->status->value === 'archived')
                    <span class="mt-3 inline-flex rounded-full bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-700">Arsip periode</span>
                @endif
            </div>

            @if ($chairperson)
                <section aria-labelledby="chairperson-heading">
                    <h3 id="chairperson-heading" class="mb-5 text-center text-xs font-bold uppercase tracking-[0.18em] text-slate-500">Ketua umum</h3>
                    <div class="flex justify-center">
                        <x-organization-member-card :member="$chairperson" accent="yellow" />
                    </div>
                </section>
            @endif

            @if ($executiveOfficers->isNotEmpty())
                <div class="mx-auto h-8 w-px bg-green-300" aria-hidden="true"></div>
                <section aria-labelledby="executive-heading">
                    <h3 id="executive-heading" class="mb-5 text-center text-xs font-bold uppercase tracking-[0.18em] text-slate-500">Sekretaris dan bendahara umum</h3>
                    <div class="grid grid-cols-1 justify-items-center gap-5 min-[440px]:grid-cols-2">
                        @foreach ($executiveOfficers as $member)
                            @php($accent = ['pink', 'blue'][$loop->index % 2])
                            <x-organization-member-card :member="$member" :accent="$accent" />
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($bidangs->isNotEmpty())
                <div class="mx-auto h-8 w-px bg-green-300" aria-hidden="true"></div>
                <section aria-labelledby="departments-heading">
                    <div class="mb-6 text-center">
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-500">Tingkat bidang</p>
                        <h3 id="departments-heading" class="mt-1 font-heading text-xl font-bold text-slate-900">Ketua bidang dan anggota</h3>
                    </div>

                    <div class="grid gap-6 xl:grid-cols-2">
                        @foreach ($bidangs as $bidang)
                            <section class="ipm-card overflow-hidden rounded-3xl">
                                <header class="border-b border-slate-200 bg-white px-5 py-5 sm:px-6">
                                    <h4 class="font-heading text-lg font-bold text-slate-900">{{ $bidang->name }}</h4>
                                    @if ($bidang->description)
                                        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $bidang->description }}</p>
                                    @endif
                                </header>

                                @if ($bidang->members->isNotEmpty())
                                    <div class="grid grid-cols-1 justify-items-center gap-5 bg-slate-50/70 p-5 min-[440px]:grid-cols-2 sm:p-6">
                                        @foreach ($bidang->members as $member)
                                            @php($accent = ['yellow', 'pink', 'blue', 'green'][$loop->index % 4])
                                            <x-organization-member-card :member="$member" :accent="$accent" />
                                        @endforeach
                                    </div>
                                @else
                                    <p class="bg-slate-50/70 px-5 py-8 text-center text-sm text-slate-500">Belum ada anggota yang ditambahkan pada bidang ini.</p>
                                @endif
                            </section>
                        @endforeach
                    </div>
                </section>
            @else
                <div class="ipm-card p-6 text-center">
                    <p class="font-semibold text-slate-800">Data bidang untuk periode ini belum tersedia.</p>
                    <p class="mt-1 text-sm text-slate-600">Struktur akan ditampilkan setelah data organisasi diisi.</p>
                </div>
            @endif
        @else
            <div class="ipm-card p-6 text-center">
                <p class="font-semibold text-slate-800">Belum ada periode kepengurusan yang dapat ditampilkan.</p>
                <p class="mt-1 text-sm text-slate-600">Periode aktif atau arsip akan muncul di sini setelah disiapkan.</p>
            </div>
        @endif
    </section>
@endsection
