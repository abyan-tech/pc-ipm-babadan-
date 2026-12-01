<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-green-800">Penyelenggaraan MUSYCAB</p>
            <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">{{ $election ? 'Ubah pemilihan' : 'Buat pemilihan' }}</h1>
        </div>
    </x-slot>

    <section class="ipm-card p-5 sm:p-8">
        <form method="POST" action="{{ $election ? route('admin.elections.update', $election) : route('admin.elections.store') }}" class="space-y-6">
            @csrf
            @if ($election)
                @method('PUT')
                <div class="rounded-lg bg-slate-50 p-4 text-sm text-slate-700">MUSYCAB: <span class="font-semibold">{{ $election->musycab->name }}</span>. Setelah dibuka, konfigurasi dan kandidat tidak dapat diubah.</div>
            @else
                <div>
                    <x-input-label for="musycab_id" value="Kegiatan MUSYCAB" />
                    <select id="musycab_id" name="musycab_id" class="ipm-input mt-2" required>
                        <option value="">Pilih MUSYCAB</option>
                        @foreach ($musycabs as $musycab)
                            <option value="{{ $musycab->id }}" @selected(old('musycab_id') == $musycab->id)>{{ $musycab->name }} — {{ $musycab->period->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('musycab_id')" class="mt-2" />
                    @if ($musycabs->isEmpty())
                        <p class="mt-2 text-sm text-amber-800">Buat data MUSYCAB dan tambahkan kandidat sebelum membuat pemilihan.</p>
                    @endif
                </div>
            @endif
            <div>
                <x-input-label for="name" value="Nama pemilihan" />
                <x-text-input id="name" name="name" class="mt-2" :value="old('name', $election?->name)" maxlength="180" required />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="max_selections" value="Maksimal pilihan per peserta" />
                    <x-text-input id="max_selections" name="max_selections" type="number" min="1" max="255" class="mt-2" :value="old('max_selections', $election?->max_selections ?? 1)" required />
                    <x-input-error :messages="$errors->get('max_selections')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="winner_count" value="Jumlah formatur terpilih" />
                    <x-text-input id="winner_count" name="winner_count" type="number" min="1" max="255" class="mt-2" :value="old('winner_count', $election?->winner_count ?? 1)" required />
                    <x-input-error :messages="$errors->get('winner_count')" class="mt-2" />
                </div>
            </div>
            <div>
                <x-input-label value="Kandidat yang diikutkan" />
                <p class="mt-1 text-xs text-slate-500">Batas pilihan dan jumlah formatur tidak boleh melebihi jumlah kandidat. Daftar terkunci setelah pemilihan dibuka.</p>
                <x-input-error :messages="$errors->get('candidate_ids')" class="mt-2" />
                @foreach ($musycabs as $musycab)
                    @php
                        $selectedIds = old('candidate_ids', $election?->candidates->pluck('id')->all() ?? []);
                    @endphp
                    <fieldset @if (! $election) data-election-musycab="{{ $musycab->id }}" hidden @endif class="mt-3 space-y-2 rounded-lg border border-slate-200 p-4">
                        <legend class="px-2 text-sm font-semibold text-slate-700">{{ $musycab->name }}</legend>
                        @forelse ($musycab->candidates as $candidate)
                            <label class="flex items-start gap-3 rounded-md p-2 hover:bg-slate-50">
                                <input type="checkbox" name="candidate_ids[]" value="{{ $candidate->id }}" @checked(in_array($candidate->id, $selectedIds)) @disabled(! $election) class="mt-1 rounded border-slate-300 text-green-700 focus:ring-green-700">
                                <span>
                                    <span class="block text-sm font-semibold text-slate-800">{{ $candidate->name }}</span>
                                    <span class="block text-xs text-slate-500">{{ $candidate->origin_name }}</span>
                                </span>
                            </label>
                        @empty
                            <p class="text-sm text-slate-500">Belum ada kandidat untuk MUSYCAB ini.</p>
                        @endforelse
                    </fieldset>
                @endforeach
                @if ($election && $election->candidates->isEmpty())
                    <p class="mt-2 text-sm text-amber-800">Tidak ada kandidat terpilih. Kembali ke pengelolaan kandidat sebelum menyimpan.</p>
                @endif
            </div>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.elections.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Batal</a>
                <x-primary-button>{{ $election ? 'Simpan konfigurasi' : 'Simpan sebagai draft' }}</x-primary-button>
            </div>
        </form>
    </section>

    @unless ($election)
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const selector = document.getElementById('musycab_id');
                const candidateGroups = document.querySelectorAll('[data-election-musycab]');
                const updateCandidates = () => {
                    candidateGroups.forEach((group) => {
                        const selected = group.dataset.electionMusycab === selector.value;
                        group.hidden = !selected;
                        group.querySelectorAll('input').forEach((input) => {
                            input.disabled = !selected;
                        });
                    });
                };
                selector.addEventListener('change', updateCandidates);
                updateCandidates();
            });
        </script>
    @endunless
</x-app-layout>
