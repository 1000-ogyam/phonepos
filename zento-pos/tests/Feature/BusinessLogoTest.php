<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessLogoTest extends TestCase
{
    use RefreshDatabase;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $dir = storage_path('app/public/brand');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $this->file = $dir.'/logo-test.png';
        file_put_contents($this->file, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    }

    protected function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
        parent::tearDown();
    }

    public function test_uploaded_logo_shows_in_the_sidebar_tab_and_sign_in_page(): void
    {
        app(SettingsRepository::class)->set('business_logo', 'brand/logo-test.png');
        $owner = User::query()->where('email', 'owner@zentopos.test')->first();

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('rel="icon"', false)
            ->assertSee('class="sidebar-logo"', false);

        $this->get(route('brand.logo'))->assertOk();

        $this->post('/logout');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('rel="icon"', false)
            ->assertSee(route('brand.logo'), false);
    }
}
