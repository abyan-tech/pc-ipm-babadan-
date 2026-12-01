<x-app-layout>
    <x-slot name="header">
        <h2 class="font-heading text-xl font-bold text-slate-900">
            Profil akun
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="space-y-6">
            <div class="ipm-card p-4 sm:p-8">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="ipm-card p-4 sm:p-8">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
