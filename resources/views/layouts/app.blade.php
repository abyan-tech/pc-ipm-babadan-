<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 antialiased">
        <div x-data="{ sidebarOpen: false }" class="min-h-screen lg:flex">
            <div x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-30 bg-slate-950/50 lg:hidden" @click="sidebarOpen = false" aria-hidden="true"></div>
            <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 flex w-72 flex-col bg-[#004D26] text-white transition-transform duration-200 lg:static lg:z-auto lg:translate-x-0">
                <div class="flex h-20 items-center gap-3 border-b border-white/10 px-6">
                    <x-application-logo class="h-11 w-11" />
                    <div>
                        <p class="font-heading text-sm font-bold">PC IPM Babadan</p>
                        <p class="text-xs text-white/70">Portal administrasi</p>
                    </div>
                    <button type="button" class="ml-auto rounded-lg p-2 text-white/80 hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300 lg:hidden" @click="sidebarOpen = false" aria-label="Tutup menu">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <nav class="flex-1 space-y-1 px-3 py-5" aria-label="Navigasi utama">
                    @if (auth()->user()->hasRole(\App\Enums\UserRole::Superadmin, \App\Enums\UserRole::Admin))
                        <a href="{{ route('admin.dashboard') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('admin.dashboard')])>
                            Dashboard
                        </a>
                        @if (auth()->user()->hasRole(\App\Enums\UserRole::Superadmin))
                            <a href="{{ route('admin.operators.index') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('admin.operators.*')])>
                                Akun operator
                            </a>
                        @endif
                        @if (auth()->user()->hasPermission('periods.manage'))
                            <a href="{{ route('admin.periods.index') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('admin.periods.*')])>
                                Periode
                            </a>
                        @endif
                        @if (auth()->user()->hasPermission('participants.view'))
                            <a href="{{ route('admin.participants.index') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('admin.participants.*')])>
                                Verifikasi peserta
                            </a>
                        @endif
                        @if (auth()->user()->hasPermission('organization.manage'))
                            <a href="{{ route('admin.bidangs.index') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('admin.bidangs.*')])>
                                Bidang
                            </a>
                        @endif
                        @if (auth()->user()->hasPermission('members.manage'))
                            <a href="{{ route('admin.members.index') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('admin.members.*')])>
                                Anggota
                            </a>
                        @endif
                        @if (auth()->user()->hasPermission('programs.manage'))
                            <a href="{{ route('admin.programs.index') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('admin.programs.*')])>
                                Program kerja
                            </a>
                        @endif
                        @if (auth()->user()->hasPermission('website.settings.manage'))
                            <a href="{{ route('admin.website-settings.edit') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('admin.website-settings.*')])>
                                Profil website
                            </a>
                        @endif
                        @if (auth()->user()->hasPermission('lpj.manage') || auth()->user()->hasPermission('lpj.review'))
                            <a href="{{ route('admin.lpj.index') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('admin.lpj.*')])>
                                Administrasi LPJ
                            </a>
                        @endif
                        @if (auth()->user()->hasPermission('musycab.manage'))
                            <a href="{{ route('admin.musycabs.index') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('admin.musycabs.index', 'admin.musycabs.create', 'admin.musycabs.edit')])>
                                MUSYCAB
                            </a>
                        @endif
                        @if (auth()->user()->hasPermission('candidates.manage'))
                            <a href="{{ route('admin.candidates.index') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('admin.candidates.*', 'admin.musycabs.candidates.*')])>
                                Kandidat
                            </a>
                        @endif
                        @if (auth()->user()->hasPermission('elections.manage') || auth()->user()->hasPermission('elections.results.view_aggregate'))
                            <a href="{{ route('admin.elections.index') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('admin.elections.*')])>
                                Pemilihan formatur
                            </a>
                        @endif
                    @else
                        <a href="{{ auth()->user()->verification_status === \App\Enums\VerificationStatus::Approved ? route('participant.dashboard') : route('participant.status') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('participant.dashboard', 'participant.status')])>
                            {{ auth()->user()->verification_status === \App\Enums\VerificationStatus::Approved ? 'Dashboard' : 'Status registrasi' }}
                        </a>
                        @if (auth()->user()->verification_status === \App\Enums\VerificationStatus::Approved)
                            <a href="{{ route('participant.lpj.index') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('participant.lpj.*')])>
                                Dokumen LPJ
                            </a>
                            <a href="{{ route('participant.elections.index') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('participant.elections.*')])>
                                Pemilihan formatur
                            </a>
                        @endif
                    @endif
                    <a href="{{ route('profile.edit') }}" @class(['flex items-center rounded-lg px-4 py-3 text-sm font-semibold transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300', 'bg-[#FFC700] !text-slate-900' => request()->routeIs('profile.*')])>
                        Profil akun
                    </a>
                </nav>
                <div class="border-t border-white/10 p-4">
                    <p class="truncate px-2 text-sm font-semibold">{{ auth()->user()->name }}</p>
                    <p class="truncate px-2 pb-3 text-xs text-white/70">{{ auth()->user()->email }}</p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-sm font-medium text-white/90 transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-yellow-300">
                            Keluar
                        </button>
                    </form>
                </div>
            </aside>
            <div class="min-w-0 flex-1">
                <header class="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-slate-200 bg-white px-4 sm:px-6 lg:hidden">
                    <button type="button" @click="sidebarOpen = true" class="rounded-lg p-2 text-slate-700 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-green-700" aria-label="Buka menu">
                        <span aria-hidden="true">☰</span>
                    </button>
                    <span class="flex items-center gap-2 font-heading text-sm font-bold">
                        <x-application-logo class="h-9 w-9" />
                        PC IPM Babadan
                    </span>
                </header>
                @isset($header)
                    <header class="border-b border-slate-200 bg-white px-4 py-5 sm:px-6">
                        <div class="mx-auto max-w-7xl">
                            {{ $header }}
                        </div>
                    </header>
                @endisset
                <main class="mx-auto max-w-7xl p-4 sm:p-6 lg:p-8">
                    <x-flash-message />
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
