<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\PermissionPreset;
use App\Models\User;
use App\Services\PermissionManagementService;
use Database\Seeders\PermissionPresetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ParticipantVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_routes_require_the_relevant_permissions(): void
    {
        $operator = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);
        $participant = $this->createParticipant();

        $this->actingAs($operator)->get(route('admin.participants.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('admin.participants.show', $participant))->assertForbidden();
        $this->actingAs($operator)->get(route('admin.participants.photo', $participant))->assertForbidden();
        $this->actingAs($operator)
            ->post(route('admin.participants.approve', $participant))
            ->assertForbidden();
        $this->actingAs($operator)
            ->post(route('admin.participants.reject', $participant), ['reason' => 'Data tidak lengkap.'])
            ->assertForbidden();

        $this->assertSame(VerificationStatus::Pending, $participant->fresh()->verification_status);
    }

    public function test_verification_operator_can_reject_and_participant_can_resubmit_corrected_data(): void
    {
        Storage::fake('local');
        $operator = $this->createVerificationOperator();
        $participant = $this->createParticipant([
            'name' => 'Nama Salah',
            'identity_number' => null,
            'origin_name' => 'Ranting Lama',
        ]);

        $this->actingAs($operator)
            ->get(route('admin.participants.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Nama Salah')
            ->assertSee('Ranting Lama');

        $this->actingAs($operator)
            ->get(route('admin.participants.show', $participant))
            ->assertOk()
            ->assertSee('Belum diisi')
            ->assertSee('minta informasi atau dokumen pendukung')
            ->assertDontSee($participant->password, false)
            ->assertDontSee('name="password"', false);

        $reason = 'Mohon perbaiki nama dan asal ranting sesuai data organisasi.';
        $this->actingAs($operator)
            ->post(route('admin.participants.reject', $participant), ['reason' => $reason])
            ->assertRedirect(route('admin.participants.show', $participant));

        $participant->refresh();
        $this->assertSame(VerificationStatus::Rejected, $participant->verification_status);
        $this->assertSame($reason, $participant->rejection_reason);
        $this->assertDatabaseHas('participant_verification_histories', [
            'user_id' => $participant->id,
            'from_status' => VerificationStatus::Pending->value,
            'to_status' => VerificationStatus::Rejected->value,
            'reason' => $reason,
            'changed_by' => $operator->id,
        ]);

        $this->actingAs($participant)
            ->get(route('participant.status'))
            ->assertOk()
            ->assertSee($reason)
            ->assertSee(route('participant.registration.edit'));

        $this->actingAs($participant)
            ->put(route('participant.registration.update'), [
                'name' => 'Nama Diperbaiki',
                'email' => $participant->email,
                'whatsapp' => '+628123456789',
                'identity_number' => '',
                'origin_name' => 'Ranting Babadan',
                'profile_photo' => UploadedFile::fake()->image('foto-baru.jpg')->size(20 * 1024),
                'role' => UserRole::Superadmin->value,
                'verification_status' => VerificationStatus::Approved->value,
            ])
            ->assertRedirect(route('participant.status'))
            ->assertSessionHas('status', 'Data registrasi berhasil diperbarui dan dikirim ulang untuk verifikasi.');

        $participant->refresh();
        $this->assertSame(UserRole::Participant, $participant->role);
        $this->assertSame(VerificationStatus::Pending, $participant->verification_status);
        $this->assertSame('Nama Diperbaiki', $participant->name);
        $this->assertSame('Ranting Babadan', $participant->origin_name);
        $this->assertNotNull($participant->profile_photo_path);
        Storage::disk('local')->assertExists($participant->profile_photo_path);
        $this->assertNull($participant->identity_number);
        $this->assertNull($participant->rejection_reason);
        $this->assertDatabaseHas('participant_verification_histories', [
            'user_id' => $participant->id,
            'from_status' => VerificationStatus::Rejected->value,
            'to_status' => VerificationStatus::Pending->value,
            'reason' => 'Peserta memperbarui data dan mengirim ulang registrasi.',
            'changed_by' => $participant->id,
        ]);

        $this->actingAs($participant)
            ->get(route('participant.status'))
            ->assertOk()
            ->assertSee('Registrasi Anda sedang ditinjau')
            ->assertSee($reason);
    }

    public function test_operator_can_approve_pending_participant_and_unlock_participant_area(): void
    {
        $operator = $this->createVerificationOperator();
        $participant = $this->createParticipant();

        $this->actingAs($operator)
            ->post(route('admin.participants.approve', $participant))
            ->assertRedirect(route('admin.participants.show', $participant));

        $participant->refresh();
        $this->assertSame(VerificationStatus::Approved, $participant->verification_status);
        $this->assertSame($operator->id, $participant->verified_by);
        $this->assertNotNull($participant->verified_at);
        $this->assertDatabaseHas('participant_verification_histories', [
            'user_id' => $participant->id,
            'from_status' => VerificationStatus::Pending->value,
            'to_status' => VerificationStatus::Approved->value,
            'changed_by' => $operator->id,
        ]);

        $this->actingAs($participant)->get('/peserta')->assertOk();
        $this->actingAs($participant)->get(route('participant.status'))->assertRedirect(route('participant.dashboard'));
    }

    public function test_rejection_requires_a_reason_and_only_pending_participants_can_be_reviewed(): void
    {
        $operator = $this->createVerificationOperator();
        $participant = $this->createParticipant();

        $this->actingAs($operator)
            ->from(route('admin.participants.show', $participant))
            ->post(route('admin.participants.reject', $participant))
            ->assertSessionHasErrors('reason');

        $this->actingAs($operator)
            ->post(route('admin.participants.reject', $participant), [
                'reason' => 'Data organisasi tidak dapat diverifikasi.',
            ])
            ->assertRedirect(route('admin.participants.show', $participant));

        $this->actingAs($operator)
            ->post(route('admin.participants.approve', $participant))
            ->assertSessionHasErrors('participant');

        $this->assertSame(VerificationStatus::Rejected, $participant->fresh()->verification_status);
    }

    public function test_participant_photo_is_private_and_only_visible_to_verification_operators(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $operator = $this->createVerificationOperator();
        $participant = $this->createParticipant([
            'profile_photo_path' => 'participant-photos/profile.jpg',
        ]);
        Storage::disk('local')->put($participant->profile_photo_path, 'private image');

        $this->actingAs($operator)
            ->get(route('admin.participants.photo', $participant))
            ->assertOk()
            ->assertHeader('content-disposition', 'inline; filename=profile.jpg')
            ->assertHeader('cache-control', 'no-store, private');

        Storage::disk('public')->assertMissing($participant->profile_photo_path);
    }

    public function test_participant_cannot_edit_another_participants_rejected_registration(): void
    {
        $participant = $this->createParticipant([
            'verification_status' => VerificationStatus::Rejected,
            'rejection_reason' => 'Perlu diperbaiki.',
        ]);
        $otherParticipant = $this->createParticipant([
            'email' => 'other-participant@example.test',
            'verification_status' => VerificationStatus::Rejected,
            'rejection_reason' => 'Perlu diperbaiki.',
        ]);

        $this->actingAs($participant)->get(route('participant.registration.edit'))->assertOk();
        $this->actingAs($participant)
            ->put(route('participant.registration.update'), [
                'name' => 'Nama baru',
                'email' => $otherParticipant->email,
                'whatsapp' => '+628123456789',
                'origin_name' => 'Ranting',
            ])
            ->assertSessionHasErrors('email');

        $this->actingAs($participant)
            ->get(route('admin.participants.show', $otherParticipant))
            ->assertForbidden();
    }

    private function createVerificationOperator(): User
    {
        $this->seed(PermissionPresetSeeder::class);
        $superadmin = User::factory()->create([
            'role' => UserRole::Superadmin,
            'verification_status' => null,
        ]);
        $operator = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);
        $preset = PermissionPreset::query()
            ->where('slug', 'operator-verifikasi')
            ->firstOrFail();

        app(PermissionManagementService::class)->assignPreset($superadmin, $operator, $preset);

        return $operator;
    }

    private function createParticipant(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => UserRole::Participant,
            'verification_status' => VerificationStatus::Pending,
            'whatsapp' => '+628123456789',
            'identity_number' => 'NIA-TEST-1',
            'origin_name' => 'Ranting Babadan',
        ], $attributes));
    }
}
