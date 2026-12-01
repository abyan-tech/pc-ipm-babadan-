<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_shows_participant_registration_fields(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Nama lengkap')
            ->assertSee('Nomor WhatsApp')
            ->assertSee('NIA / nomor identitas organisasi (opsional)')
            ->assertSee('Asal ranting / sekolah')
            ->assertSee('maks. 20 MB');
    }

    public function test_registration_creates_a_pending_participant_without_requiring_identity_number(): void
    {
        $response = $this->post('/register', [
            'name' => 'Peserta Uji',
            'email' => 'peserta@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'whatsapp' => '+628123456789',
            'identity_number' => '',
            'origin_name' => 'Ranting Babadan',
        ]);

        $user = User::query()->where('email', 'peserta@example.test')->firstOrFail();

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame(UserRole::Participant, $user->role);
        $this->assertSame(VerificationStatus::Pending, $user->verification_status);
        $this->assertNull($user->identity_number);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertDatabaseHas('participant_verification_histories', [
            'user_id' => $user->id,
            'from_status' => null,
            'to_status' => VerificationStatus::Pending->value,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'activity' => 'participant.registered',
        ]);

        $this->get(route('dashboard'))->assertRedirect(route('participant.status'));
        $this->get(route('participant.status'))
            ->assertOk()
            ->assertSee('Registrasi Anda sedang ditinjau');
    }

    public function test_public_registration_cannot_assign_a_privileged_role_or_approved_status(): void
    {
        $this->post('/register', [
            'name' => 'Peserta Tidak Tepercaya',
            'email' => 'untrusted@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'whatsapp' => '+628123456789',
            'origin_name' => 'Sekolah Babadan',
            'role' => UserRole::Superadmin->value,
            'verification_status' => VerificationStatus::Approved->value,
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'untrusted@example.test',
            'role' => UserRole::Participant->value,
            'verification_status' => VerificationStatus::Pending->value,
        ]);
    }

    public function test_registration_requires_contact_and_origin_information(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Data Belum Lengkap',
            'email' => 'incomplete@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors(['whatsapp', 'origin_name']);

        $this->assertDatabaseMissing('users', ['email' => 'incomplete@example.test']);
        $this->assertGuest();
    }

    public function test_registration_accepts_a_20mb_profile_photo_and_rejects_larger_files(): void
    {
        Storage::fake('local');

        $this->post('/register', [
            'name' => 'Peserta Foto Besar',
            'email' => 'foto-besar@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'whatsapp' => '+628123456789',
            'origin_name' => 'Ranting Babadan',
            'profile_photo' => UploadedFile::fake()->image('foto.jpg')->size(20 * 1024),
        ])->assertRedirect(route('dashboard'));

        $participant = User::query()->where('email', 'foto-besar@example.test')->firstOrFail();
        $this->assertNotNull($participant->profile_photo_path);
        Storage::disk('local')->assertExists($participant->profile_photo_path);

        $this->post(route('logout'));

        $this->from('/register')->post('/register', [
            'name' => 'Peserta Foto Terlalu Besar',
            'email' => 'foto-terlalu-besar@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'whatsapp' => '+628123456789',
            'origin_name' => 'Ranting Babadan',
            'profile_photo' => UploadedFile::fake()->image('foto-terlalu-besar.jpg')->size((20 * 1024) + 1),
        ])->assertSessionHasErrors('profile_photo');

        $this->assertDatabaseMissing('users', ['email' => 'foto-terlalu-besar@example.test']);
    }
}
