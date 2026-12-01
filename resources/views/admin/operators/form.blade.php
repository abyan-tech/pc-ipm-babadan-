<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Akses sistem</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">{{ $operator ? 'Kelola akun operator' : 'Tambah akun operator' }}</h1>
        </div>
    </x-slot>

    <form method="POST" action="{{ $operator ? route('admin.operators.update', $operator) : route('admin.operators.store') }}" class="ipm-card space-y-6 p-5 sm:p-7">
        @csrf
        @if ($operator)
            @method('PUT')
        @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="name" value="Nama lengkap" />
                <x-text-input id="name" name="name" class="mt-2" :value="old('name', $operator?->name)" required autocomplete="name" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="username" value="Username" />
                <x-text-input id="username" name="username" class="mt-2" :value="old('username', $operator?->username)" required autocomplete="username" />
                <x-input-error :messages="$errors->get('username')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="email" value="Email" />
                <x-text-input id="email" name="email" type="email" class="mt-2" :value="old('email', $operator?->email)" required autocomplete="email" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="password" :value="$operator ? 'Password baru (opsional)' : 'Password'" />
                <x-text-input id="password" name="password" type="password" class="mt-2" :required="! $operator" autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                @if ($operator)
                    <p class="mt-2 text-xs text-slate-500">Kosongkan jika tidak ingin mengganti password.</p>
                @endif
            </div>
            <div>
                <x-input-label for="password_confirmation" value="Konfirmasi password" />
                <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-2" :required="! $operator" autocomplete="new-password" />
            </div>
            @unless ($operator)
                <div>
                    <x-input-label for="permission_preset_id" value="Preset izin awal" />
                    <select id="permission_preset_id" name="permission_preset_id" class="ipm-input mt-2" required>
                        <option value="">Pilih preset</option>
                        @foreach ($presets as $preset)
                            <option value="{{ $preset->id }}" @selected((string) old('permission_preset_id') === (string) $preset->id)>
                                {{ $preset->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('permission_preset_id')" class="mt-2" />
                </div>
            @endunless
        </div>

        <div class="flex flex-wrap gap-3">
            <x-primary-button>{{ $operator ? 'Simpan perubahan akun' : 'Buat akun operator' }}</x-primary-button>
            <a href="{{ route('admin.operators.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Kembali</a>
        </div>
    </form>

    @if ($operator)
        <section class="ipm-card mt-6 border border-red-200 p-5 sm:p-7">
            <h2 class="font-heading text-lg font-bold text-red-800">Hapus akun operator</h2>
            <p class="mt-1 text-sm text-slate-600">Akun dan izinnya akan dihapus permanen. Riwayat aktivitas tetap tersimpan, tetapi tidak lagi tertaut ke akun ini.</p>
            <form method="POST" action="{{ route('admin.operators.destroy', $operator) }}" class="mt-4" onsubmit="return confirm('Hapus akun operator ini secara permanen? Riwayat aktivitas akan tetap disimpan tanpa pemilik.');">
                @csrf
                @method('DELETE')
                <button class="rounded-lg border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700">Hapus akun operator</button>
            </form>
        </section>

        <section class="ipm-card mt-6 space-y-5 p-5 sm:p-7">
            <div>
                <h2 class="font-heading text-lg font-bold text-slate-900">Preset izin</h2>
                <p class="mt-1 text-sm text-slate-600">Preset memberi kumpulan izin awal; Anda dapat menambah atau mencabut preset kapan saja.</p>
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($presets as $preset)
                    @php($assigned = $operator->permissionPresets->contains('id', $preset->id))
                    <div class="flex items-center justify-between gap-4 rounded-lg border border-slate-200 p-4">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $preset->name }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $preset->description }}</p>
                        </div>
                        @if ($assigned)
                            <form method="POST" action="{{ route('admin.operators.presets.destroy', [$operator, $preset]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-700">Cabut</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.operators.presets.store', [$operator, $preset]) }}">
                                @csrf
                                <button class="rounded-lg border border-green-200 px-3 py-2 text-xs font-semibold text-green-800">Tambah</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <section class="ipm-card mt-6 overflow-hidden">
            <div class="border-b border-slate-200 p-5 sm:p-7">
                <h2 class="font-heading text-lg font-bold text-slate-900">Izin individual</h2>
                <p class="mt-1 text-sm text-slate-600">Izinkan atau tolak izin tertentu untuk akun ini. “Gunakan preset” menghapus override dan mengikuti preset yang aktif.</p>
                <p class="mt-2 text-sm font-semibold text-amber-800">Izin melihat rincian suara peserta hanya tersedia untuk superadmin dan tidak dapat diberikan di sini.</p>
                <x-input-error :messages="$errors->get('effect')" class="mt-2" />
            </div>
            <div class="divide-y divide-slate-100">
                @foreach ($permissions as $permission)
                    @php($override = $operator->permissionOverrides->firstWhere('permission_id', $permission->id))
                    <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $permission->key }}</p>
                            <p class="text-sm text-slate-600">{{ $permission->description }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('admin.operators.permissions.update', [$operator, $permission]) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PUT')
                                <select name="effect" aria-label="Override {{ $permission->key }}" class="ipm-input min-w-36">
                                    <option value="" @selected(! $override)>Gunakan preset</option>
                                    <option value="allow" @selected($override?->effect === \App\Enums\PermissionEffect::Allow)>Izinkan</option>
                                    <option value="deny" @selected($override?->effect === \App\Enums\PermissionEffect::Deny)>Tolak</option>
                                </select>
                                <button class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">Simpan</button>
                            </form>
                            @if ($override)
                                <form method="POST" action="{{ route('admin.operators.permissions.destroy', [$operator, $permission]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-700">Gunakan preset</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</x-app-layout>
