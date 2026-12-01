@extends('layouts.public')

@section('title', 'Profil organisasi')

@section('content')
    <section class="bg-[#FFFBEB] px-4 py-12 sm:px-6 sm:py-16">
        <div class="mx-auto max-w-4xl">
            <p class="text-sm font-semibold text-green-800">Tentang organisasi</p>
            <h1 class="mt-2 font-heading text-3xl font-extrabold text-slate-900">{{ $settings?->organization_name ?? 'Profil PC IPM Babadan' }}</h1>
            @if ($settings?->about)
                <div class="mt-6 whitespace-pre-line text-base leading-8 text-slate-700">{{ $settings->about }}</div>
            @else
                <div class="mt-6 rounded-xl border border-yellow-200 bg-white p-5 text-sm leading-6 text-slate-600">
                    Profil organisasi belum diisi. Informasi akan ditampilkan setelah diperbarui oleh pengelola website.
                </div>
            @endif
        </div>
    </section>

    <section class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 md:grid-cols-2">
        <article class="ipm-card p-6">
            <h2 class="font-heading text-xl font-bold text-slate-900">Sejarah</h2>
            @if ($settings?->history)
                <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">{{ $settings->history }}</p>
            @else
                <p class="mt-3 text-sm text-slate-500">Informasi sejarah belum tersedia.</p>
            @endif
        </article>
        <article class="ipm-card p-6">
            <h2 class="font-heading text-xl font-bold text-slate-900">Visi</h2>
            @if ($settings?->vision)
                <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">{{ $settings->vision }}</p>
            @else
                <p class="mt-3 text-sm text-slate-500">Informasi visi belum tersedia.</p>
            @endif
        </article>
        <article class="ipm-card p-6">
            <h2 class="font-heading text-xl font-bold text-slate-900">Misi</h2>
            @if ($settings?->mission)
                <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">{{ $settings->mission }}</p>
            @else
                <p class="mt-3 text-sm text-slate-500">Informasi misi belum tersedia.</p>
            @endif
        </article>
        <article class="ipm-card p-6">
            <h2 class="font-heading text-xl font-bold text-slate-900">Kontak</h2>
            @if ($settings?->contact_email || $settings?->contact_whatsapp || $settings?->instagram_url)
                <ul class="mt-3 space-y-2 text-sm text-slate-600">
                    @if ($settings->contact_email)
                        <li>Email: <a class="font-semibold text-green-800 hover:underline" href="mailto:{{ $settings->contact_email }}">{{ $settings->contact_email }}</a></li>
                    @endif
                    @if ($settings->contact_whatsapp)
                        <li>WhatsApp: {{ $settings->contact_whatsapp }}</li>
                    @endif
                    @if ($settings->instagram_url)
                        <li><a class="font-semibold text-green-800 hover:underline" href="{{ $settings->instagram_url }}" target="_blank" rel="noopener noreferrer">Instagram organisasi</a></li>
                    @endif
                </ul>
            @else
                <p class="mt-3 text-sm text-slate-500">Informasi kontak belum tersedia.</p>
            @endif
        </article>
    </section>
@endsection
