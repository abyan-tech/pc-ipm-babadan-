<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-green-800">Akses sistem</p>
                <h1 class="mt-1 font-heading text-2xl font-bold text-slate-900">Akun admin/operator</h1>
            </div>
            <a href="{{ route('admin.operators.create') }}" class="ipm-button">Tambah operator</a>
        </div>
    </x-slot>

    <section class="ipm-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 sm:px-6">Akun</th>
                        <th class="px-4 py-3">Preset izin</th>
                        <th class="px-4 py-3">Dibuat</th>
                        <th class="px-4 py-3 sm:px-6">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($operators as $operator)
                        <tr>
                            <td class="px-4 py-4 sm:px-6">
                                <p class="font-semibold text-slate-900">{{ $operator->name }}</p>
                                <p class="text-xs text-slate-600">{{ $operator->email }} · {{ '@'.$operator->username }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-700">
                                {{ $operator->permissionPresets->pluck('name')->join(', ') ?: 'Belum ada preset' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ $operator->created_at->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-4 sm:px-6">
                                <a href="{{ route('admin.operators.edit', $operator) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Kelola akun & izin</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-12 text-center text-sm text-slate-600">Belum ada akun admin/operator.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($operators->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">{{ $operators->links() }}</div>
        @endif
    </section>
</x-app-layout>
