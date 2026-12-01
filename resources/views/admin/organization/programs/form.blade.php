<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Organisasi</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">{{ $program ? 'Ubah program kerja' : 'Tambah program kerja' }}</h1>
        </div>
    </x-slot>

    <section class="ipm-card p-5 sm:p-8">
        <form method="POST" enctype="multipart/form-data" action="{{ $program ? route('admin.programs.update', $program) : route('admin.programs.store') }}" class="space-y-6">
            @csrf
            @if ($program)
                @method('PUT')
                <div class="rounded-lg bg-slate-50 p-4 text-sm text-slate-700">Periode: <span class="font-semibold">{{ $program->period->name }}</span>. Program tidak dapat dipindahkan ke periode lain.</div>
            @else
                <div>
                    <x-input-label for="period_id" value="Periode" />
                    <select id="period_id" name="period_id" class="ipm-input mt-2" required>
                        <option value="">Pilih periode</option>
                        @foreach ($periods as $period)
                            <option value="{{ $period->id }}" @selected(old('period_id') == $period->id)>{{ $period->name }} ({{ $period->status->value }})</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('period_id')" class="mt-2" />
                </div>
            @endif
            <div>
                <x-input-label for="bidang_id" value="Bidang" />
                <select id="bidang_id" name="bidang_id" class="ipm-input mt-2" required>
                    <option value="">Pilih bidang</option>
                    @foreach ($bidangs as $bidang)
                        <option value="{{ $bidang->id }}" @selected(old('bidang_id', $program?->bidang_id) == $bidang->id)>
                            {{ $bidang->period?->name ? $bidang->period->name.' — ' : '' }}{{ $bidang->name }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('bidang_id')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="name" value="Nama program" />
                <x-text-input id="name" name="name" class="mt-2" :value="old('name', $program?->name)" maxlength="180" required />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="description" value="Deskripsi" />
                <textarea id="description" name="description" rows="5" maxlength="10000" class="ipm-input mt-2" required>{{ old('description', $program?->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="goals" value="Tujuan (opsional)" />
                <textarea id="goals" name="goals" rows="3" maxlength="5000" class="ipm-input mt-2">{{ old('goals', $program?->goals) }}</textarea>
                <x-input-error :messages="$errors->get('goals')" class="mt-2" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="date" value="Tanggal" />
                    <x-text-input id="date" name="date" type="date" class="mt-2" :value="old('date', $program?->date?->format('Y-m-d'))" required />
                    <x-input-error :messages="$errors->get('date')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="status" value="Status pelaksanaan" />
                    <select id="status" name="status" class="ipm-input mt-2" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $program?->status?->value ?? 'planned') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('status')" class="mt-2" />
                </div>
            </div>
            <div>
                <x-input-label for="documentation" value="Dokumentasi (PDF/JPG/PNG/WebP, maks. 5 MB)" />
                <input id="documentation" name="documentation" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="ipm-input mt-2">
                <x-input-error :messages="$errors->get('documentation')" class="mt-2" />
                @if ($program?->documentation_path)
                    <a href="{{ route('admin.programs.documentation', $program) }}" class="mt-2 inline-block text-sm font-semibold text-green-800 hover:underline">Unduh dokumentasi saat ini</a>
                @endif
            </div>
            <div>
                <input type="hidden" name="published" value="0">
                <label for="published" class="flex items-center gap-3 text-sm font-semibold text-slate-700">
                    <input id="published" name="published" type="checkbox" value="1" class="rounded border-slate-300 text-green-700 focus:ring-green-700" @checked(old('published', $program?->published ?? false))>
                    Publikasikan kepada pengunjung website
                </label>
                <x-input-error :messages="$errors->get('published')" class="mt-2" />
            </div>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.programs.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Batal</a>
                <x-primary-button>{{ $program ? 'Simpan perubahan' : 'Simpan program' }}</x-primary-button>
            </div>
        </form>
    </section>
</x-app-layout>
