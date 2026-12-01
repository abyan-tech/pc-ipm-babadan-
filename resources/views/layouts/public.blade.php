<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title') — {{ config('app.name') }}</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50 text-slate-800 antialiased">
        <div class="pb-24 lg:pb-0">
            <header class="relative z-30 border-b border-slate-200 bg-white/95 lg:sticky lg:top-0 lg:backdrop-blur">
                <div class="mx-auto grid max-w-7xl grid-cols-[1fr_auto] items-center gap-3 px-4 py-3 sm:px-6 lg:grid-cols-[1fr_auto_1fr] lg:gap-6">
                    <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2.5">
                        <x-application-logo class="h-10 w-10 shrink-0" />
                        <span class="truncate font-heading text-sm font-bold text-slate-900 sm:text-base">PC IPM Babadan</span>
                    </a>

                    <x-public-navigation />

                    <div class="flex items-center justify-end gap-2">
                        @guest
                            <a href="{{ route('register') }}" class="hidden rounded-full px-3 py-2 text-sm font-semibold text-[#004D26] hover:bg-slate-100 sm:inline-flex">Daftar</a>
                            <a href="{{ route('login') }}" class="rounded-full bg-[#004D26] px-3 py-2 text-xs font-semibold text-white transition hover:bg-green-900 sm:px-4 sm:text-sm">Masuk</a>
                        @else
                            <a href="{{ route('dashboard') }}" class="rounded-full bg-[#004D26] px-3 py-2 text-xs font-semibold text-white transition hover:bg-green-900 sm:px-4 sm:text-sm">Dashboard</a>
                        @endguest
                    </div>
                </div>
                @guest
                    <div class="border-t border-slate-100 px-4 py-2 text-center sm:hidden">
                        <a href="{{ route('register') }}" class="text-xs font-semibold text-[#004D26]">Daftar sebagai peserta</a>
                    </div>
                @endguest
            </header>

            <main @if (request()->routeIs('home') && auth()->guest()) data-home-fade-up-region @endif>
                @yield('content')
            </main>

            <footer class="bg-[#004D26] px-4 py-6 text-sm text-white sm:px-6">
                <div class="mx-auto flex max-w-7xl flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <span class="font-semibold">PC Ikatan Pelajar Muhammadiyah Babadan</span>
                    <span class="text-white/75">Portal Informasi dan Administrasi</span>
                </div>
            </footer>
        </div>
    </body>
</html>
