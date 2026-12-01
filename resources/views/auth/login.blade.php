<x-guest-layout>
    <div class="mb-6">
        <p class="text-sm font-semibold text-green-800">Portal PC IPM Babadan</p>
        <h1 class="mt-2 font-heading text-2xl font-bold text-slate-900">Masuk ke akun</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Gunakan email dan password akun Anda.</p>
    </div>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="space-y-2">
            <x-input-label for="email" value="Alamat email" />
            <x-text-input id="email" class="ipm-input" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-5 space-y-2">
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" class="ipm-input" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-5">
            <label for="remember" class="inline-flex items-center gap-2 text-sm text-slate-600">
                <input id="remember" type="checkbox" class="rounded border-slate-300 text-green-700 shadow-sm focus:ring-green-700" name="remember">
                <span>Ingat saya</span>
            </label>
        </div>

        <div class="mt-6">
            <x-primary-button class="w-full">
                Masuk
            </x-primary-button>
        </div>
    </form>

    <p class="mt-5 text-center text-sm text-slate-600">
        Belum punya akun peserta?
        <a href="{{ route('register') }}" class="font-semibold text-green-800 hover:underline">Daftar di sini</a>
    </p>
</x-guest-layout>
