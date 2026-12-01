<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Pengaturan publik</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Profil website</h1>
        </div>
    </x-slot>

    <section class="ipm-card p-5 sm:p-8">
        <form method="POST" action="{{ route('admin.website-settings.update') }}" class="space-y-6">
            @csrf
            @method('PUT')
            <div>
                <x-input-label for="organization_name" value="Nama organisasi" />
                <x-text-input id="organization_name" name="organization_name" class="mt-2" :value="old('organization_name', $settings->organization_name)" maxlength="150" required />
                <x-input-error :messages="$errors->get('organization_name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="about" value="Profil singkat" />
                <textarea id="about" name="about" rows="5" maxlength="10000" class="ipm-input mt-2">{{ old('about', $settings->about) }}</textarea>
                <x-input-error :messages="$errors->get('about')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="history" value="Sejarah organisasi" />
                <textarea id="history" name="history" rows="5" maxlength="10000" class="ipm-input mt-2">{{ old('history', $settings->history) }}</textarea>
                <x-input-error :messages="$errors->get('history')" class="mt-2" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="vision" value="Visi" />
                    <textarea id="vision" name="vision" rows="4" maxlength="5000" class="ipm-input mt-2">{{ old('vision', $settings->vision) }}</textarea>
                    <x-input-error :messages="$errors->get('vision')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="mission" value="Misi" />
                    <textarea id="mission" name="mission" rows="4" maxlength="5000" class="ipm-input mt-2">{{ old('mission', $settings->mission) }}</textarea>
                    <x-input-error :messages="$errors->get('mission')" class="mt-2" />
                </div>
            </div>
            <div class="grid gap-5 sm:grid-cols-3">
                <div>
                    <x-input-label for="contact_email" value="Email kontak" />
                    <x-text-input id="contact_email" name="contact_email" type="email" class="mt-2" :value="old('contact_email', $settings->contact_email)" maxlength="255" />
                    <x-input-error :messages="$errors->get('contact_email')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="contact_whatsapp" value="WhatsApp" />
                    <x-text-input id="contact_whatsapp" name="contact_whatsapp" class="mt-2" :value="old('contact_whatsapp', $settings->contact_whatsapp)" maxlength="32" />
                    <x-input-error :messages="$errors->get('contact_whatsapp')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="instagram_url" value="URL Instagram" />
                    <x-text-input id="instagram_url" name="instagram_url" type="url" class="mt-2" :value="old('instagram_url', $settings->instagram_url)" maxlength="255" />
                    <x-input-error :messages="$errors->get('instagram_url')" class="mt-2" />
                </div>
            </div>
            <div class="flex justify-end"><x-primary-button>Simpan profil website</x-primary-button></div>
        </form>
    </section>
</x-app-layout>
