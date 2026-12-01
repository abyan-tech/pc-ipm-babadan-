<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EntranceAnimationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_guest_homepage_marks_content_for_fade_up(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-home-fade-up-region', false);

        $this->get(route('public.profile'))
            ->assertOk()
            ->assertDontSee('data-home-fade-up-region', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('data-home-fade-up-region', false);
    }

    public function test_authenticated_homepage_and_internal_pages_do_not_mark_content_for_fade_up(): void
    {
        $superadmin = User::factory()->create([
            'role' => UserRole::Superadmin,
            'verification_status' => null,
        ]);
        $this->actingAs($superadmin)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-home-fade-up-region', false);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('data-home-fade-up-region', false);

        $participant = User::factory()->create([
            'role' => UserRole::Participant,
            'verification_status' => VerificationStatus::Approved,
        ]);
        $this->actingAs($participant)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-home-fade-up-region', false);

        $this->get(route('participant.dashboard'))
            ->assertOk()
            ->assertDontSee('data-home-fade-up-region', false);
    }
}
