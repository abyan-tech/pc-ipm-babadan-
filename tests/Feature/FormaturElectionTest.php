<?php

namespace Tests\Feature;

use App\Enums\ElectionStatus;
use App\Enums\MusycabStatus;
use App\Enums\PeriodStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\ElectionTieResolution;
use App\Models\Musycab;
use App\Models\Period;
use App\Models\PermissionPreset;
use App\Models\User;
use App\Services\PermissionManagementService;
use Database\Seeders\PermissionPresetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormaturElectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_participants_cast_one_immutable_vote_and_only_see_published_aggregate_results(): void
    {
        [$superadmin, $operator, $musycab, $candidates] = $this->prepareElectionSetup();

        $this->actingAs($operator)
            ->get(route('admin.elections.create'))
            ->assertOk()
            ->assertSee($musycab->name)
            ->assertSee($candidates[0]->name);

        $election = $this->createElection($operator, $musycab, $candidates, 2, 1);
        $this->actingAs($operator)
            ->get(route('admin.elections.edit', $election))
            ->assertOk()
            ->assertSee($election->name);
        $this->actingAs($operator)->get(route('admin.elections.index'))->assertOk();

        $this->actingAs($operator)
            ->post(route('admin.elections.open', $election))
            ->assertRedirect(route('admin.elections.index'));
        $this->assertSame(ElectionStatus::Open, $election->fresh()->status);

        $participantOne = $this->createParticipant('pemilih.satu@example.test');
        $participantTwo = $this->createParticipant('pemilih.dua@example.test');

        $this->actingAs($participantOne)
            ->get(route('participant.elections.index'))
            ->assertOk()
            ->assertSee($election->name);
        $this->actingAs($participantOne)
            ->get(route('participant.elections.show', $election))
            ->assertOk()
            ->assertSee($candidates[0]->name)
            ->assertDontSee('Perolehan suara');
        $this->actingAs($participantOne)
            ->post(route('participant.elections.vote', $election), [
                'candidate_ids' => array_map(fn (Candidate $candidate) => $candidate->id, $candidates),
            ])
            ->assertSessionHasErrors('candidate_ids');
        $this->actingAs($participantOne)
            ->post(route('participant.elections.vote', $election), [
                'candidate_ids' => [$candidates[0]->id, $candidates[1]->id],
            ])
            ->assertRedirect(route('participant.elections.show', $election));
        $this->assertDatabaseHas('election_ballots', [
            'election_id' => $election->id,
            'participant_id' => $participantOne->id,
        ]);
        $this->assertDatabaseCount('election_ballot_choices', 2);

        $this->actingAs($participantOne)
            ->post(route('participant.elections.vote', $election), [
                'candidate_ids' => [$candidates[2]->id],
            ])
            ->assertSessionHasErrors('ballot');
        $this->actingAs($participantOne)
            ->get(route('participant.elections.show', $election))
            ->assertOk()
            ->assertSee('Suara tercatat')
            ->assertDontSee($candidates[0]->name);

        $this->actingAs($participantTwo)
            ->post(route('participant.elections.vote', $election), [
                'candidate_ids' => [$candidates[0]->id],
            ])
            ->assertRedirect(route('participant.elections.show', $election));

        $this->actingAs($operator)
            ->get(route('admin.elections.results', $election))
            ->assertNotFound();
        $this->actingAs($participantOne)
            ->get(route('participant.elections.results', $election))
            ->assertNotFound();
        $this->actingAs($operator)
            ->get(route('admin.elections.votes', $election))
            ->assertForbidden();

        $this->actingAs($operator)
            ->post(route('admin.elections.close', $election))
            ->assertRedirect(route('admin.elections.index'));
        $this->actingAs($operator)
            ->get(route('admin.elections.results', $election))
            ->assertOk()
            ->assertSee($candidates[0]->name)
            ->assertSee($candidates[1]->name)
            ->assertDontSee($participantOne->email)
            ->assertDontSee($participantTwo->email);

        $this->actingAs($operator)
            ->post(route('admin.elections.publish', $election))
            ->assertRedirect(route('admin.elections.index'));
        $this->actingAs($participantOne)
            ->get(route('participant.elections.results', $election))
            ->assertOk()
            ->assertSee($election->name)
            ->assertSee('Terpilih')
            ->assertDontSee('Pilihan kandidat');

        $this->actingAs($operator)
            ->get(route('admin.elections.votes', $election))
            ->assertForbidden();
        $this->actingAs($superadmin)
            ->get(route('admin.elections.votes', $election))
            ->assertOk()
            ->assertSee($participantOne->email)
            ->assertSee($candidates[0]->name);

        $this->assertSame(MusycabStatus::Planned, $musycab->fresh()->status);
    }

    public function test_period_cannot_be_archived_activated_over_or_deleted_during_an_open_election(): void
    {
        [$superadmin, $operator, $musycab, $candidates] = $this->prepareElectionSetup();
        $election = $this->createElection($operator, $musycab, $candidates, 1, 1);
        $this->actingAs($operator)->post(route('admin.elections.open', $election));
        $replacement = $this->createPeriod(PeriodStatus::Draft);

        $this->actingAs($superadmin)
            ->post(route('admin.periods.archive', $musycab->period_id))
            ->assertSessionHasErrors('period');
        $this->actingAs($superadmin)
            ->post(route('admin.periods.activate', $replacement))
            ->assertSessionHasErrors('period');
        $this->actingAs($superadmin)
            ->delete(route('admin.periods.destroy', $musycab->period_id))
            ->assertSessionHasErrors('period');

        $this->assertSame(PeriodStatus::Active, $musycab->period->fresh()->status);
        $this->assertSame(ElectionStatus::Open, $election->fresh()->status);
    }

    public function test_musycab_can_be_edited_and_deleted_before_an_election_starts(): void
    {
        [$superadmin, $operator, $musycab, $candidates] = $this->prepareElectionSetup();
        $election = $this->createElection($operator, $musycab, $candidates, 1, 1);

        $this->actingAs($operator)
            ->get(route('admin.musycabs.index'))
            ->assertOk()
            ->assertSee(route('admin.musycabs.edit', $musycab))
            ->assertSee(route('admin.musycabs.destroy', $musycab));

        $this->actingAs($operator)
            ->put(route('admin.musycabs.update', $musycab), [
                'name' => 'MUSYCAB Babadan Revisi',
                'description' => 'Data diperbarui sebelum pemilihan.',
                'venue' => 'Aula Baru',
                'starts_at' => '2026-12-10',
                'ends_at' => '2026-12-11',
                'status' => MusycabStatus::Planned->value,
            ])
            ->assertRedirect(route('admin.musycabs.index'));

        $musycab->refresh();
        $this->assertSame('MUSYCAB Babadan Revisi', $musycab->name);

        $this->actingAs($operator)
            ->delete(route('admin.musycabs.destroy', $musycab))
            ->assertRedirect(route('admin.musycabs.index'));

        $this->assertDatabaseMissing('musycabs', ['id' => $musycab->id]);
        $this->assertDatabaseMissing('elections', ['id' => $election->id]);
        foreach ($candidates as $candidate) {
            $this->assertDatabaseMissing('candidates', ['id' => $candidate->id]);
        }
    }

    public function test_musycab_cannot_be_edited_or_deleted_after_an_election_starts(): void
    {
        [, $operator, $musycab, $candidates] = $this->prepareElectionSetup();
        $election = $this->createElection($operator, $musycab, $candidates, 1, 1);
        $this->actingAs($operator)->post(route('admin.elections.open', $election));

        $this->actingAs($operator)
            ->put(route('admin.musycabs.update', $musycab), [
                'name' => 'MUSYCAB Diubah',
                'description' => null,
                'venue' => null,
                'starts_at' => null,
                'ends_at' => null,
                'status' => MusycabStatus::Planned->value,
            ])
            ->assertSessionHasErrors('musycab');
        $this->actingAs($operator)
            ->delete(route('admin.musycabs.destroy', $musycab))
            ->assertSessionHasErrors('musycab');

        $this->assertDatabaseHas('musycabs', ['id' => $musycab->id]);
        $this->assertSame(ElectionStatus::Open, $election->fresh()->status);
    }

    public function test_only_superadmin_can_resolve_a_cutoff_tie_and_operator_cannot_publish_before_resolution(): void
    {
        [$superadmin, $operator, $musycab, $candidates] = $this->prepareElectionSetup();
        $election = $this->createElection($operator, $musycab, $candidates, 2, 1);

        $this->actingAs($operator)->post(route('admin.elections.open', $election));
        $participant = $this->createParticipant('pemilih.tie@example.test');
        $this->actingAs($participant)
            ->post(route('participant.elections.vote', $election), [
                'candidate_ids' => [$candidates[0]->id, $candidates[1]->id],
            ])
            ->assertRedirect(route('participant.elections.show', $election));
        $this->actingAs($operator)->post(route('admin.elections.close', $election));

        $this->actingAs($operator)
            ->get(route('admin.elections.results', $election))
            ->assertOk()
            ->assertSee('Keputusan superadmin diperlukan');
        $this->actingAs($operator)
            ->post(route('admin.elections.publish', $election))
            ->assertSessionHasErrors('election');
        $this->actingAs($operator)
            ->post(route('admin.elections.resolve-tie', $election), [
                'candidate_ids' => [$candidates[1]->id],
                'reason' => 'Keputusan operator.',
            ])
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->post(route('admin.elections.resolve-tie', $election), [
                'candidate_ids' => [$candidates[1]->id],
                'reason' => 'Dipilih berdasarkan hasil musyawarah superadmin.',
            ])
            ->assertRedirect(route('admin.elections.results', $election));
        $this->assertDatabaseHas('election_tie_resolutions', [
            'election_id' => $election->id,
            'resolved_by' => $superadmin->id,
        ]);
        $this->assertDatabaseHas('election_tie_resolution_candidates', [
            'election_tie_resolution_id' => ElectionTieResolution::query()->where('election_id', $election->id)->value('id'),
            'candidate_id' => $candidates[1]->id,
        ]);

        $this->actingAs($operator)
            ->post(route('admin.elections.publish', $election))
            ->assertRedirect(route('admin.elections.index'));
        $this->actingAs($participant)
            ->get(route('participant.elections.results', $election))
            ->assertOk()
            ->assertSee($candidates[1]->name)
            ->assertSee('Terpilih');
    }

    public function test_pending_participants_and_unpermitted_admins_cannot_vote_or_manage_elections(): void
    {
        [$superadmin, $operator, $musycab, $candidates] = $this->prepareElectionSetup();
        $election = $this->createElection($operator, $musycab, $candidates, 1, 1);
        $this->actingAs($operator)->post(route('admin.elections.open', $election));

        $pending = User::factory()->create([
            'role' => UserRole::Participant,
            'verification_status' => VerificationStatus::Pending,
        ]);
        $this->actingAs($pending)
            ->get(route('participant.elections.index'))
            ->assertRedirect(route('participant.status'));

        $unpermitted = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);
        $this->actingAs($unpermitted)->get(route('admin.musycabs.index'))->assertForbidden();
        $this->actingAs($unpermitted)->get(route('admin.candidates.index'))->assertForbidden();
        $this->actingAs($unpermitted)->get(route('admin.elections.index'))->assertForbidden();
        $this->actingAs($unpermitted)
            ->post(route('participant.elections.vote', $election), [
                'candidate_ids' => [$candidates[0]->id],
            ])
            ->assertForbidden();

        $this->assertSame(MusycabStatus::Planned, $musycab->fresh()->status);
        $this->assertTrue($superadmin->hasPermission('votes.view_details'));
    }

    private function prepareElectionSetup(): array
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
        $preset = PermissionPreset::query()->where('slug', 'operator-musycab')->firstOrFail();
        app(PermissionManagementService::class)->assignPreset($superadmin, $operator, $preset);
        $period = $this->createPeriod();

        $this->actingAs($operator)->get(route('admin.musycabs.create'))->assertOk();
        $this->actingAs($operator)
            ->post(route('admin.musycabs.store'), [
                'period_id' => $period->id,
                'name' => 'MUSYCAB Babadan',
                'description' => 'Pemilihan formatur tingkat cabang.',
                'venue' => 'Aula',
                'starts_at' => '2026-12-10',
                'ends_at' => '2026-12-11',
                'status' => MusycabStatus::Planned->value,
            ])
            ->assertRedirect(route('admin.musycabs.index'));
        $musycab = Musycab::query()->where('name', 'MUSYCAB Babadan')->firstOrFail();
        $this->actingAs($operator)
            ->get(route('admin.musycabs.index'))
            ->assertOk()
            ->assertSee(route('admin.musycabs.edit', $musycab))
            ->assertSee(route('admin.musycabs.destroy', $musycab));
        $this->actingAs($operator)->get(route('admin.musycabs.edit', $musycab))->assertOk();
        $this->actingAs($operator)
            ->put(route('admin.musycabs.update', $musycab), [
                'name' => 'MUSYCAB Babadan',
                'description' => 'Pemilihan formatur tingkat cabang.',
                'venue' => 'Aula',
                'starts_at' => '2026-12-10',
                'ends_at' => '2026-12-11',
                'status' => MusycabStatus::Planned->value,
            ])
            ->assertRedirect(route('admin.musycabs.index'));
        $this->actingAs($operator)->get(route('admin.candidates.index'))->assertOk();
        $this->actingAs($operator)->get(route('admin.musycabs.candidates.show', $musycab))->assertOk();
        $this->actingAs($operator)->get(route('admin.musycabs.candidates.create', $musycab))->assertOk();

        $candidates = [];
        foreach ([
            ['name' => 'Kandidat Satu', 'candidate_number' => 1],
            ['name' => 'Kandidat Dua', 'candidate_number' => 2],
            ['name' => 'Kandidat Tiga', 'candidate_number' => 3],
        ] as $candidateData) {
            $this->actingAs($operator)
                ->post(route('admin.musycabs.candidates.store', $musycab), [
                    ...$candidateData,
                    'origin_name' => 'Ranting Babadan',
                    'biography' => 'Profil kandidat.',
                ])
                ->assertRedirect(route('admin.musycabs.candidates.show', $musycab));
            $candidates[] = Candidate::query()->where('name', $candidateData['name'])->firstOrFail();
        }
        $this->actingAs($operator)->get(route('admin.musycabs.candidates.show', $musycab))->assertOk();
        $this->actingAs($operator)
            ->get(route('admin.musycabs.candidates.edit', [$musycab, $candidates[0]]))
            ->assertOk();
        $this->actingAs($operator)
            ->put(route('admin.musycabs.candidates.update', [$musycab, $candidates[0]]), [
                'name' => $candidates[0]->name,
                'origin_name' => $candidates[0]->origin_name,
                'candidate_number' => $candidates[0]->candidate_number,
                'biography' => $candidates[0]->biography,
            ])
            ->assertRedirect(route('admin.musycabs.candidates.show', $musycab));

        $this->actingAs($operator)
            ->post(route('admin.musycabs.candidates.store', $musycab), [
                'name' => 'Kandidat Sementara',
                'origin_name' => 'Ranting Babadan',
                'candidate_number' => 4,
            ])
            ->assertRedirect(route('admin.musycabs.candidates.show', $musycab));
        $temporaryCandidate = Candidate::query()->where('name', 'Kandidat Sementara')->firstOrFail();
        $this->actingAs($operator)
            ->delete(route('admin.musycabs.candidates.destroy', [$musycab, $temporaryCandidate]))
            ->assertRedirect(route('admin.musycabs.candidates.show', $musycab));

        return [$superadmin, $operator, $musycab, $candidates];
    }

    private function createElection(
        User $operator,
        Musycab $musycab,
        array $candidates,
        int $maxSelections,
        int $winnerCount,
    ): Election {
        $this->actingAs($operator)
            ->post(route('admin.elections.store'), [
                'musycab_id' => $musycab->id,
                'name' => 'Pemilihan Formatur 2026',
                'max_selections' => $maxSelections,
                'winner_count' => $winnerCount,
                'candidate_ids' => array_map(fn (Candidate $candidate) => $candidate->id, $candidates),
            ])
            ->assertRedirect(route('admin.elections.index'));

        return Election::query()->where('name', 'Pemilihan Formatur 2026')->firstOrFail();
    }

    private function createParticipant(string $email): User
    {
        return User::factory()->create([
            'email' => $email,
            'role' => UserRole::Participant,
            'verification_status' => VerificationStatus::Approved,
        ]);
    }

    private function createPeriod(PeriodStatus $status = PeriodStatus::Active): Period
    {
        $period = new Period;
        $period->forceFill([
            'name' => 'Periode 2026–2028',
            'start_year' => 2026,
            'end_year' => 2028,
            'status' => $status,
        ]);
        $period->save();

        return $period;
    }
}
