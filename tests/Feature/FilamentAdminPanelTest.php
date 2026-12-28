<?php

namespace Tests\Feature;

use App\Models\KerjaKonkrit;
use App\Models\User;
use App\Services\HtmlSanitizerService;
use App\Services\WebpImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FilamentAdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_html_sanitizer_strips_xss_and_keeps_safe_markup(): void
    {
        $sanitizer = app(HtmlSanitizerService::class);

        $dirty = '<p>Halo <strong>Warga</strong></p><script>alert(1)</script><a href="javascript:alert(2)" onclick="evil()">Klik</a>';
        $clean = $sanitizer->sanitize($dirty);

        $this->assertStringContainsString('<p>Halo <strong>Warga</strong></p>', $clean);
        $this->assertStringNotContainsString('<script>', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
    }

    public function test_kerja_konkrit_model_sanitizes_content_on_save(): void
    {
        $record = KerjaKonkrit::query()->create([
            'title' => 'Uji Sanitasi',
            'slug' => 'uji-sanitasi',
            'content' => '<p>Aman</p><script>alert("xss")</script>',
        ]);

        $this->assertStringContainsString('<p>Aman</p>', $record->content);
        $this->assertStringNotContainsString('<script>', $record->content);
    }

    public function test_webp_image_service_converts_uploaded_image_to_webp(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('sample.jpg', 1200, 800);
        $path = app(WebpImageService::class)->storeAsWebp($file, 'tests-webp');

        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_authenticated_admin_can_access_filament_pages_and_resources(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertOk();
        $this->actingAs($user)->get('/admin/manage-profile')->assertOk();
        $this->actingAs($user)->get('/admin/kerja-konkrits')->assertOk();
        $this->actingAs($user)->get('/admin/gagasans')->assertOk();
        $this->actingAs($user)->get('/admin/testimonials')->assertOk();
        $this->actingAs($user)->get('/admin/schedules')->assertOk();
        $this->actingAs($user)->get('/admin/aspirations')->assertOk();
    }
}
