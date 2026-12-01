<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Area peserta</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Perbaiki registrasi</h1>
        </div>
    </x-slot>

    <section class="ipm-card p-5 sm:p-8">
        <p class="mb-6 text-sm leading-6 text-slate-600">Perbarui data yang diminta administrator. Setelah dikirim, status akan kembali menjadi menunggu verifikasi.</p>
        <form method="POST" action="{{ route('participant.registration.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')
            <div>
                <x-input-label for="name" value="Nama lengkap" />
                <x-text-input id="name" name="name" class="mt-2" :value="old('name', $participant->name)" maxlength="255" required />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="email" value="Email aktif" />
                <x-text-input id="email" name="email" type="email" class="mt-2" :value="old('email', $participant->email)" maxlength="255" required />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="whatsapp" value="Nomor WhatsApp" />
                <x-text-input id="whatsapp" name="whatsapp" type="tel" class="mt-2" :value="old('whatsapp', $participant->whatsapp)" maxlength="32" required />
                <x-input-error :messages="$errors->get('whatsapp')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="identity_number" value="NIA / nomor identitas organisasi (opsional)" />
                <x-text-input id="identity_number" name="identity_number" class="mt-2" :value="old('identity_number', $participant->identity_number)" maxlength="100" />
                <p class="mt-1 text-xs leading-5 text-slate-500">Jika belum memiliki NIA, kolom boleh dikosongkan. Verifikasi manual tetap diperlukan.</p>
                <x-input-error :messages="$errors->get('identity_number')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="origin_name" value="Asal ranting / sekolah" />
                <x-text-input id="origin_name" name="origin_name" class="mt-2" :value="old('origin_name', $participant->origin_name)" maxlength="255" required />
                <x-input-error :messages="$errors->get('origin_name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="profile_photo" value="Foto profil baru (opsional, JPG/PNG/WebP maks. 20 MB)" />
                <input id="profile_photo" name="profile_photo" type="file" accept=".jpg,.jpeg,.png,.webp" class="ipm-input mt-2">
                <x-input-error :messages="$errors->get('profile_photo')" class="mt-2" />
                @if ($participant->profile_photo_path)
                    <p class="mt-2 text-xs text-slate-500">Foto profil tersimpan. Pilih berkas baru jika ingin menggantinya.</p>
                @endif
            </div>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('participant.status') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Batal</a>
                <x-primary-button>Kirim ulang registrasi</x-primary-button>
            </div>
        </form>
    </section>
</x-app-layout>
