<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class InitialSuperadminSeeder extends Seeder
{
    public function run(): void
    {
        $name = $this->input('INITIAL_SUPERADMIN_NAME', 'Nama superadmin');
        $email = $this->input('INITIAL_SUPERADMIN_EMAIL', 'Email superadmin');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Email superadmin awal tidak valid.');
        }

        $existingUser = User::query()->where('email', $email)->first();

        if ($existingUser) {
            if ($existingUser->role !== UserRole::Superadmin) {
                throw new RuntimeException('Email tersebut sudah digunakan akun non-superadmin.');
            }

            $this->command?->info('Akun superadmin dengan email tersebut sudah tersedia; tidak ada perubahan.');

            return;
        }

        $username = $this->input('INITIAL_SUPERADMIN_USERNAME', 'Username superadmin');

        if (User::query()->where('username', $username)->exists()) {
            throw new RuntimeException('Username superadmin awal sudah digunakan.');
        }

        $password = $this->password();

        $user = new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'username' => $username,
            'password' => $password,
            'role' => UserRole::Superadmin,
            'email_verified_at' => now(),
        ]);
        $user->save();

        $this->command?->info('Akun superadmin awal berhasil dibuat.');
    }

    private function input(string $key, string $label): string
    {
        $value = trim((string) env($key, ''));

        if ($value !== '') {
            return $value;
        }

        if (! $this->command) {
            throw new RuntimeException("Isi {$key} di .env sebelum menjalankan seeder superadmin.");
        }

        $value = trim((string) $this->command->ask($label));

        if ($value === '') {
            throw new RuntimeException("{$label} wajib diisi.");
        }

        return $value;
    }

    private function password(): string
    {
        $password = (string) env('INITIAL_SUPERADMIN_PASSWORD', '');

        if ($password !== '') {
            if (mb_strlen($password) < 12) {
                throw new RuntimeException('INITIAL_SUPERADMIN_PASSWORD harus minimal 12 karakter.');
            }

            return $password;
        }

        if (! $this->command || $this->command->option('no-interaction')) {
            throw new RuntimeException('Isi INITIAL_SUPERADMIN_PASSWORD di .env sebelum menjalankan seeder superadmin.');
        }

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $password = (string) $this->command->secret('Password superadmin (minimal 12 karakter)');

            if (mb_strlen($password) < 12) {
                $this->command->error('Password harus minimal 12 karakter. Silakan coba lagi.');

                continue;
            }

            $confirmation = (string) $this->command->secret('Konfirmasi password superadmin');

            if (hash_equals($password, $confirmation)) {
                return $password;
            }

            $this->command->error('Password dan konfirmasi tidak sama. Silakan coba lagi.');
        }

        throw new RuntimeException('Password superadmin gagal dikonfirmasi setelah 3 percobaan.');
    }
}
