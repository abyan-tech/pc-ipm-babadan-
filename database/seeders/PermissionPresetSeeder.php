<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\PermissionPreset;
use Illuminate\Database\Seeder;

class PermissionPresetSeeder extends Seeder
{
    public function run(): void
    {
        $permissionDescriptions = [
            'participants.view' => 'Melihat data peserta yang diperlukan untuk tugas verifikasi.',
            'participants.verify' => 'Menyetujui, menolak, dan meminta informasi verifikasi peserta.',
            'periods.manage' => 'Membuat dan mengelola periode kepemimpinan.',
            'organization.manage' => 'Mengelola bidang dan struktur organisasi.',
            'members.manage' => 'Mengelola anggota dan jabatan organisasi.',
            'programs.manage' => 'Mengelola program kerja.',
            'website.settings.manage' => 'Mengelola profil dan informasi publik website.',
            'lpj.manage' => 'Mengelola dokumen dan arsip LPJ.',
            'lpj.review' => 'Memeriksa dan memberi catatan pada LPJ.',
            'musycab.manage' => 'Mengelola data MUSYCAB.',
            'candidates.manage' => 'Mengelola kandidat formatur.',
            'elections.manage' => 'Mengelola pelaksanaan pemilihan.',
            'elections.results.view_aggregate' => 'Melihat rekapitulasi agregat pemilihan.',
            'votes.view_details' => 'Melihat pilihan suara per peserta; khusus superadmin.',
        ];

        $permissions = [];

        foreach ($permissionDescriptions as $key => $description) {
            $permissions[$key] = Permission::query()->updateOrCreate(
                ['key' => $key],
                [
                    'description' => $description,
                    'superadmin_only' => $key === 'votes.view_details',
                ],
            );
        }

        $presets = [
            'operator-verifikasi' => [
                'name' => 'Operator Verifikasi',
                'description' => 'Mengelola verifikasi peserta.',
                'permissions' => ['participants.view', 'participants.verify'],
            ],
            'operator-organisasi' => [
                'name' => 'Operator Organisasi',
                'description' => 'Mengelola struktur organisasi, anggota, dan program kerja.',
                'permissions' => ['organization.manage', 'members.manage', 'programs.manage'],
            ],
            'operator-lpj' => [
                'name' => 'Operator LPJ',
                'description' => 'Mengelola dokumen dan arsip LPJ.',
                'permissions' => ['lpj.manage', 'lpj.review'],
            ],
            'operator-musycab' => [
                'name' => 'Operator MUSYCAB',
                'description' => 'Mengelola MUSYCAB, kandidat, dan pemilihan serta melihat hasil agregat.',
                'permissions' => [
                    'musycab.manage',
                    'candidates.manage',
                    'elections.manage',
                    'elections.results.view_aggregate',
                ],
            ],
        ];

        foreach ($presets as $slug => $presetData) {
            $preset = PermissionPreset::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $presetData['name'],
                    'description' => $presetData['description'],
                ],
            );

            $preset->permissions()->sync(
                collect($presetData['permissions'])
                    ->map(fn (string $key): int => $permissions[$key]->id)
                    ->all(),
            );
        }
    }
}
