@props(['member', 'accent' => 'yellow'])

@php
    $colors = [
        'yellow' => 'bg-[#FFFBEB]',
        'pink' => 'bg-rose-50',
        'blue' => 'bg-sky-50',
        'green' => 'bg-emerald-50',
    ][$accent] ?? 'bg-[#FFFBEB]';
@endphp

<div x-data class="w-full max-w-[13rem]">
    <button
        type="button"
        class="group relative block aspect-[4/9] w-full cursor-pointer overflow-hidden rounded-full border border-white/90 {{ $colors }} text-center shadow-sm transition duration-300 ease-out hover:-translate-y-1 hover:shadow-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#007A3D] active:scale-[0.99]"
        aria-haspopup="dialog"
        aria-label="Lihat detail {{ $member->name }}"
        @click="$refs.memberDialog.showModal()"
    >
        <span class="absolute inset-x-3 top-[7%] z-10 px-2">
            <span class="line-clamp-2 block min-h-12 w-full font-heading text-base font-bold leading-6 text-slate-900">{{ $member->name }}</span>
            <span class="mt-1 line-clamp-2 block min-h-10 text-sm font-medium leading-5 text-slate-600">{{ $member->position }}</span>
        </span>
        <span class="absolute inset-x-0 bottom-0 top-[30%] overflow-hidden rounded-[50%]">
            @if ($member->photo_path)
                <img
                    src="{{ asset('storage/'.$member->photo_path) }}"
                    alt="Foto {{ $member->name }}"
                    class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-105"
                    loading="lazy"
                    decoding="async"
                >
            @else
                <span class="flex h-full w-full flex-col items-center justify-center gap-2 bg-white/40 text-[#004D26]" aria-label="Foto belum tersedia">
                    <span class="font-heading text-2xl font-extrabold">IPM</span>
                    <span class="text-xs font-medium">Foto belum tersedia</span>
                </span>
            @endif
        </span>
    </button>

    <dialog
        x-ref="memberDialog"
        aria-labelledby="member-dialog-title-{{ $member->id }}"
        aria-modal="true"
        class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-3xl overflow-y-auto rounded-3xl border-0 bg-white p-0 shadow-2xl backdrop:bg-slate-950/60"
        @click.self="$el.close()"
        @keydown.escape.prevent="$el.close()"
    >
        <div class="grid sm:grid-cols-[0.85fr_1.15fr]">
            <div class="{{ $colors }} p-5 sm:p-7">
                @if ($member->photo_path)
                    <img
                        src="{{ asset('storage/'.$member->photo_path) }}"
                        alt="Foto {{ $member->name }}"
                        class="mx-auto aspect-[4/5] max-h-[28rem] w-full rounded-[50%] border-4 border-white object-cover shadow-md"
                        loading="lazy"
                        decoding="async"
                    >
                @else
                    <div class="mx-auto flex aspect-[4/5] max-h-[28rem] w-full flex-col items-center justify-center gap-2 rounded-[50%] border-4 border-white bg-white/70 text-[#004D26]">
                        <span class="font-heading text-3xl font-extrabold">IPM</span>
                        <span class="text-sm font-medium">Foto belum tersedia</span>
                    </div>
                @endif
            </div>

            <div class="p-6 sm:p-8">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-green-800">{{ $member->bidang->name }}</p>
                        <h2 id="member-dialog-title-{{ $member->id }}" class="mt-2 font-heading text-2xl font-bold text-slate-900">{{ $member->name }}</h2>
                        <p class="mt-1 text-sm font-semibold text-slate-600">{{ $member->position }}</p>
                    </div>
                    <button
                        type="button"
                        class="shrink-0 rounded-full p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#007A3D]"
                        aria-label="Tutup detail {{ $member->name }}"
                        @click="$refs.memberDialog.close()"
                    >
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>

                <p class="mt-6 whitespace-pre-line text-sm leading-7 text-slate-600">
                    {{ $member->short_description ?: 'Informasi singkat anggota belum tersedia.' }}
                </p>

                @if ($member->instagram_url)
                    <a
                        href="{{ $member->instagram_url }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-6 inline-flex items-center gap-2 rounded-full bg-[#004D26] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#007A3D]"
                    >
                        Instagram
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="5" />
                            <circle cx="12" cy="12" r="4" />
                            <circle cx="17.5" cy="6.5" r=".75" fill="currentColor" />
                        </svg>
                    </a>
                @endif
            </div>
        </div>
    </dialog>
</div>
