<?php

namespace Tests\Feature;

use App\Models\Aspiration;
use App\Models\Gagasan;
use App\Models\KerjaKonkrit;
use App\Models\Profile;
use App\Models\Schedule;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_pages_render_successfully(): void
    {
        Profile::query()->create([
            'full_name' => 'Tokoh Uji Publik',
            'tagline' => 'Bekerja Nyata',
            'biography' => '<p>Biografi tokoh.</p>',
        ]);

        Testimonial::query()->create([
            'name' => 'Warga Satu',
            'quote' => 'Sangat membantu.',
            'is_published' => true,
        ]);

        $published = KerjaKonkrit::query()->create([
            'title' => 'Program Nyata Satu',
            'slug' => 'program-nyata-satu',
            'category' => 'Infrastruktur',
            'content' => '<p>Detail program nyata.</p>',
            'is_published' => true,
            'published_at' => now(),
        ]);

        KerjaKonkrit::query()->create([
            'title' => 'Draft Program',
            'slug' => 'draft-program',
            'content' => '<p>Belum tayang.</p>',
            'is_published' => false,
        ]);

        Schedule::query()->create([
            'title' => 'Dialog Warga',
            'event_date' => now()->addDays(3)->toDateString(),
            'status' => Schedule::STATUS_UPCOMING,
            'is_published' => true,
        ]);

        $gagasan = Gagasan::query()->create([
            'title' => 'Gagasan Ekonomi Daerah',
            'slug' => 'gagasan-ekonomi-daerah',
            'topic' => 'Ekonomi Daerah',
            'content' => '<p>Isi gagasan.</p>',
            'is_published' => true,
            'published_at' => now(),
        ]);

        Gagasan::query()->create([
            'title' => 'Draft Gagasan',
            'slug' => 'draft-gagasan',
            'content' => '<p>Belum tayang.</p>',
            'is_published' => false,
        ]);

        $this->get('/')->assertOk();
        $this->get('/tentang-saya')->assertOk();
        $this->get('/testimoni')->assertOk();
        $this->get('/kerja-konkrit')->assertOk();
        $this->get('/kerja-konkrit/'.$published->slug)->assertOk();
        $this->get('/kerja-konkrit/draft-program')->assertNotFound();
        $this->get('/gagasan')->assertOk();
        $this->get('/gagasan/'.$gagasan->slug)->assertOk();
        $this->get('/gagasan/draft-gagasan')->assertNotFound();
        $this->get('/jadwal-kegiatan')->assertOk();
        $this->get('/aspirasi')->assertOk();
    }

    public function test_aspiration_form_stores_submission_with_attachment_and_validates_files(): void
    {
        Storage::fake('public');

        $validFile = UploadedFile::fake()->image('bukti.jpg', 600, 400);

        $response = $this->post('/aspirasi', [
            'sender_name' => 'Rina Kartika',
            'contact' => '0812-3456-7890',
            'category' => 'Infrastruktur',
            'subject' => 'Perbaikan Jalan RT 03',
            'message' => 'Mohon perbaikan jalan berlubang di depan balai RT 03.',
            'attachment' => $validFile,
        ]);

        $response->assertRedirect('/aspirasi');
        $response->assertSessionHas('success');

        $aspiration = Aspiration::query()->first();
        $this->assertNotNull($aspiration);
        $this->assertSame('Rina Kartika', $aspiration->sender_name);
        $this->assertSame(Aspiration::STATUS_NEW, $aspiration->status);
        $this->assertNotNull($aspiration->attachment_path);
        Storage::disk('public')->assertExists($aspiration->attachment_path);

        // Reject invalid attachment file type
        $badFile = UploadedFile::fake()->create('script.php', 10, 'application/x-php');

        $this->post('/aspirasi', [
            'sender_name' => 'Rina Kartika',
            'contact' => '0812-3456-7890',
            'category' => 'Infrastruktur',
            'subject' => 'Uji File Terlarang',
            'message' => 'Pesan panjang minimal sepuluh karakter.',
            'attachment' => $badFile,
        ])->assertSessionHasErrors('attachment');
    }

    public function test_aspiration_form_enforces_rate_limiting(): void
    {
        $payload = [
            'sender_name' => 'Pengirim',
            'contact' => '081200000000',
            'category' => 'Lainnya',
            'subject' => 'Uji Rate Limit',
            'message' => 'Pesan aspirasi untuk menguji pembatasan spam.',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/aspirasi', $payload)->assertRedirect('/aspirasi');
        }

        $this->post('/aspirasi', $payload)->assertStatus(429);
    }

    public function test_answered_aspirations_appear_on_home_and_aspirations_page_without_contact(): void
    {
        Aspiration::query()->create([
            'sender_name' => 'Warga Terjawab',
            'contact' => '0812-RAHASIA-999',
            'category' => 'Ekonomi & UMKM',
            'subject' => 'Pelatihan Kemasan UMKM',
            'message' => 'Mohon diadakan pelatihan desain kemasan produk lokal.',
            'status' => Aspiration::STATUS_RESOLVED,
            'admin_notes' => 'Terima kasih, pelatihan kemasan telah dijadwalkan bulan depan.',
        ]);

        Aspiration::query()->create([
            'sender_name' => 'Warga Belum Dijawab',
            'contact' => '0813-RAHASIA-888',
            'category' => 'Infrastruktur',
            'subject' => 'Masih Menunggu',
            'message' => 'Aspirasi yang belum ditanggapi.',
            'status' => Aspiration::STATUS_NEW,
        ]);

        $home = $this->get('/')->assertOk();
        $home->assertSee('Pelatihan Kemasan UMKM');
        $home->assertSee('Terima kasih, pelatihan kemasan telah dijadwalkan bulan depan.');
        $home->assertDontSee('0812-RAHASIA-999');
        $home->assertDontSee('Masih Menunggu');

        $aspirations = $this->get('/aspirasi')->assertOk();
        $aspirations->assertSee('Pelatihan Kemasan UMKM');
        $aspirations->assertSee('Terima kasih, pelatihan kemasan telah dijadwalkan bulan depan.');
        $aspirations->assertDontSee('0812-RAHASIA-999');
        $aspirations->assertDontSee('Masih Menunggu');
    }
}
