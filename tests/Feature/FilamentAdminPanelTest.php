<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageProfile;
use App\Filament\Resources\AspirationResource\Pages\EditAspiration;
use App\Filament\Resources\KerjaKonkritResource\Pages\CreateKerjaKonkrit;
use App\Filament\Resources\ScheduleResource\Pages\CreateSchedule;
use App\Filament\Resources\TestimonialResource\Pages\CreateTestimonial;
use App\Models\Aspiration;
use App\Models\KerjaKonkrit;
use App\Models\Profile;
use App\Models\Schedule;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\HtmlSanitizerService;
use App\Services\WebpImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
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
        $this->actingAs($user)->get('/admin/profile')->assertOk();
        $this->actingAs($user)->get('/admin/manage-profile')->assertOk();
        $this->actingAs($user)->get('/admin/kerja-konkrits')->assertOk();
        $this->actingAs($user)->get('/admin/gagasans')->assertOk();
        $this->actingAs($user)->get('/admin/testimonials')->assertOk();
        $this->actingAs($user)->get('/admin/schedules')->assertOk();
        $this->actingAs($user)->get('/admin/aspirations')->assertOk();
    }

    public function test_cms_crud_operations_persist_via_livewire(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // 1. ManageProfile save
        Livewire::test(ManageProfile::class)
            ->fillForm([
                'full_name' => 'Bambang Supradono',
                'tagline' => 'Tagline Uji CMS',
                'hero_summary' => 'Ringkasan hero uji coba.',
                'vision' => 'Visi uji coba.',
                'contact_email' => 'kontak@porto.batani.id',
                'contact_phone' => '+62 812-1111-2222',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(1, Profile::query()->count());
        $this->assertDatabaseHas('profiles', [
            'tagline' => 'Tagline Uji CMS',
            'contact_email' => 'kontak@porto.batani.id',
        ]);

        // 2. KerjaKonkrit create
        Livewire::test(CreateKerjaKonkrit::class)
            ->fillForm([
                'title' => 'Program Uji CMS',
                'slug' => 'program-uji-cms',
                'category' => 'Infrastruktur',
                'summary' => 'Ringkasan uji CMS.',
                'content' => '<p>Konten lengkap uji CMS.</p>',
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('kerja_konkrit', [
            'slug' => 'program-uji-cms',
            'is_published' => true,
        ]);

        // 3. Testimonial create
        Livewire::test(CreateTestimonial::class)
            ->fillForm([
                'name' => 'Warga Uji',
                'role' => 'Tokoh Masyarakat',
                'quote' => 'Sangat membantu masyarakat.',
                'sort_order' => 1,
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('testimonials', [
            'name' => 'Warga Uji',
        ]);

        // 4. Schedule create
        Livewire::test(CreateSchedule::class)
            ->fillForm([
                'title' => 'Dialog Warga Uji',
                'event_date' => now()->addDays(3)->toDateString(),
                'location' => 'Semarang',
                'status' => Schedule::STATUS_UPCOMING,
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('schedules', [
            'title' => 'Dialog Warga Uji',
        ]);

        // 5. Aspiration edit (status & admin notes)
        $aspiration = Aspiration::query()->create([
            'sender_name' => 'Pengirim Uji',
            'contact' => '08123456789',
            'category' => 'Infrastruktur',
            'subject' => 'Lampu Jalan',
            'message' => 'Mohon perbaikan lampu.',
            'status' => Aspiration::STATUS_NEW,
        ]);

        Livewire::test(EditAspiration::class, ['record' => $aspiration->getKey()])
            ->fillForm([
                'status' => Aspiration::STATUS_RESOLVED,
                'admin_notes' => 'Sudah ditindaklanjuti.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('aspirations', [
            'id' => $aspiration->id,
            'status' => Aspiration::STATUS_RESOLVED,
            'admin_notes' => 'Sudah ditindaklanjuti.',
        ]);
    }
}
