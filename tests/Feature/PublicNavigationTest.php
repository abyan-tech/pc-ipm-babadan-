<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_the_four_item_responsive_navigation(): void
    {
        $response = $this->get(route('home'))->assertOk();
        $content = $response->getContent();

        foreach (['Beranda', 'Organisasi', 'Program Kerja', 'Profil'] as $label) {
            $this->assertSame(1, substr_count($content, 'aria-label="'.$label.'"'));
        }

        $this->assertStringNotContainsString('aria-label="MUSYCAB"', $content);
        $this->assertStringContainsString('safe-area-inset-bottom', $content);
        $this->assertStringContainsString('view-transition-name: public-nav-active', $content);

        $this->get(route('public.profile'))->assertOk()->assertSee('aria-current="page"', false);
        $this->get(route('public.structure'))->assertOk()->assertSee('aria-current="page"', false);
        $this->get(route('public.programs'))->assertOk()->assertSee('aria-current="page"', false);
    }

    public function test_public_branding_uses_the_pc_ipm_babadan_logo(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('alt="Logo PC IPM Babadan"', false)
            ->assertSee('images/pc-ipm-babadan-logo.jpg');

        $this->assertFileExists(public_path('images/pc-ipm-babadan-logo.jpg'));
    }
}
