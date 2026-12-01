<x-guest-layout>
    <div class="mb-6">
        <p class="text-sm font-semibold text-green-800">Portal PC IPM Babadan</p>
        <h1 class="mt-2 font-heading text-2xl font-bold text-slate-900">Registrasi peserta</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Akun baru perlu diverifikasi administrator sebelum dapat mengakses layanan peserta.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <div>
            <x-input-label for="name" value="Nama lengkap" />
            <x-text-input id="name" name="name" class="mt-2" :value="old('name')" maxlength="255" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="email" value="Email aktif" />
            <x-text-input id="email" name="email" type="email" class="mt-2" :value="old('email')" maxlength="255" required autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="whatsapp" value="Nomor WhatsApp" />
            <x-text-input id="whatsapp" name="whatsapp" type="tel" class="mt-2" :value="old('whatsapp')" maxlength="32" required autocomplete="tel" />
            <x-input-error :messages="$errors->get('whatsapp')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="identity_number" value="NIA / nomor identitas organisasi (opsional)" />
            <x-text-input id="identity_number" name="identity_number" class="mt-2" :value="old('identity_number')" maxlength="100" />
            <p class="mt-1 text-xs leading-5 text-slate-500">Jika belum memiliki NIA, kolom boleh dikosongkan. Verifikasi manual tetap diperlukan; administrator dapat meminta informasi atau dokumen pendukung.</p>
            <x-input-error :messages="$errors->get('identity_number')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="origin_name" value="Asal ranting / sekolah" />
            <x-text-input id="origin_name" name="origin_name" class="mt-2" :value="old('origin_name')" maxlength="255" required />
            <x-input-error :messages="$errors->get('origin_name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="profile_photo" value="Foto profil (opsional, JPG/PNG/WebP maks. 20 MB)" />
            <input id="profile_photo" name="profile_photo" type="file" accept=".jpg,.jpeg,.png,.webp" class="ipm-input mt-2">
            <x-input-error :messages="$errors->get('profile_photo')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" name="password" type="password" class="mt-2" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Konfirmasi password" />
            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-2" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>
        <x-primary-button class="w-full justify-center">Kirim registrasi</x-primary-button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-600">
        Sudah memiliki akun?
        <a href="{{ route('login') }}" class="font-semibold text-green-800 hover:underline">Masuk di sini</a>
    </p>
</x-guest-layout>
