@php
    $navigationItems = [
        [
            'label' => 'Beranda',
            'icon' => 'home',
            'url' => route('home'),
            'active' => request()->routeIs('home'),
        ],
        [
            'label' => 'Organisasi',
            'icon' => 'users',
            'url' => route('public.structure'),
            'active' => request()->routeIs('public.structure'),
        ],
        [
            'label' => 'Program Kerja',
            'icon' => 'clipboard',
            'url' => route('public.programs'),
            'active' => request()->routeIs('public.programs', 'public.programs.documentation'),
        ],
        [
            'label' => 'Profil',
            'icon' => 'user',
            'url' => route('public.profile'),
            'active' => request()->routeIs('public.profile'),
        ],
    ];
@endphp

<div class="fixed inset-x-0 bottom-0 z-50 flex justify-center px-3 pb-[calc(env(safe-area-inset-bottom)+0.75rem)] pt-3 lg:static lg:z-auto lg:mx-auto lg:w-96 lg:max-w-full lg:p-0">
    <nav class="flex w-full max-w-md items-center rounded-full bg-[#004D26] p-1.5 shadow-lg shadow-green-950/20 lg:p-1" aria-label="Navigasi utama">
        @foreach ($navigationItems as $item)
            <a
                href="{{ $item['url'] }}"
                aria-label="{{ $item['label'] }}"
                title="{{ $item['label'] }}"
                @if ($item['active']) aria-current="page" @endif
                @class([
                    'relative flex min-w-0 items-center justify-center gap-1 rounded-full px-1.5 py-3 transition-all duration-300 ease-out focus-visible:z-10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-300 motion-reduce:transition-none',
                    'flex-[2] text-[#004D26]' => $item['active'],
                    'flex-1 text-white hover:bg-white/10' => ! $item['active'],
                ])
            >
                @if ($item['active'])
                    <span class="absolute inset-0 rounded-full bg-[#FFC700]" style="view-transition-name: public-nav-active" aria-hidden="true"></span>
                @endif

                <svg class="relative z-10 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    @switch($item['icon'])
                        @case('home')
                            <path d="m3 10 9-7 9 7" />
                            <path d="M5 9v11h14V9M9 20v-6h6v6" />
                            @break
                        @case('users')
                            <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                            <circle cx="10" cy="7" r="4" />
                            <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                            @break
                        @case('clipboard')
                            <rect x="5" y="4" width="14" height="17" rx="2" />
                            <path d="M9 4.5h6a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1ZM9 10h6M9 14h6M9 18h3" />
                            @break
                        @case('user')
                            <circle cx="12" cy="12" r="9" />
                            <circle cx="12" cy="9" r="3" />
                            <path d="M6.5 19a6 6 0 0 1 11 0" />
                            @break
                    @endswitch
                </svg>

                <span @class([
                    'relative z-10 overflow-hidden whitespace-nowrap text-[10px] font-semibold transition-[max-width,opacity] duration-300 ease-out sm:text-xs motion-reduce:transition-none',
                    'max-w-32 opacity-100' => $item['active'],
                    'max-w-0 opacity-0' => ! $item['active'],
                ])>
                    {{ $item['label'] }}
                </span>
            </a>
        @endforeach
    </nav>
</div>
