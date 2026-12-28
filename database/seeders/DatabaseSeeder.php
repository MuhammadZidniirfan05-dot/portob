<?php

namespace Database\Seeders;

use App\Models\Aspiration;
use App\Models\Gagasan;
use App\Models\KerjaKonkrit;
use App\Models\Profile;
use App\Models\Schedule;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@portob.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        Profile::query()->firstOrCreate(
            ['id' => 1],
            [
                'full_name' => 'Bambang Supradono',
                'tagline' => 'Bekerja Nyata untuk Masyarakat',
                'hero_summary' => 'Mewujudkan pelayanan publik yang transparan, responsif, dan berpihak pada kebutuhan warga melalui program kerja konkrit.',
                'hero_image_path' => 'profiles/bambang-supradono-hero.webp',
                'profile_photo_path' => 'profiles/bambang-supradono-profile.webp',
                'biography' => '<p>Bambang Supradono berkomitmen menghadirkan ruang kolaborasi yang terbuka antara masyarakat, pelaku usaha lokal, dan pemangku kepentingan di Jawa Tengah melalui kerja konkrit yang transparan dan berkelanjutan.</p>',
                'vision' => 'Terwujudnya masyarakat yang maju, sejahtera, dan berdaya saing.',
                'missions' => [
                    ['item' => 'Meningkatkan kualitas layanan publik berbasis transparansi.'],
                    ['item' => 'Mendorong pemberdayaan ekonomi masyarakat dan UMKM lokal.'],
                    ['item' => 'Membuka ruang aspirasi warga yang cepat ditindaklanjuti.'],
                ],
                'track_records' => [
                    [
                        'period' => '2024 - Sekarang',
                        'title' => 'Inisiator Program Kerja Konkrit',
                        'description' => 'Mengawal program pembangunan infrastruktur lingkungan dan pemberdayaan UMKM.',
                    ],
                    [
                        'period' => '2020 - 2024',
                        'title' => 'Penggerak Komunitas Sosial',
                        'description' => 'Aktif menginisiasi kegiatan pendidikan dan bakti sosial warga.',
                    ],
                ],
                'contact_email' => 'kontak@portob.test',
                'contact_phone' => '+62 812-0000-0000',
            ],
        );

        if (Testimonial::query()->count() === 0) {
            Testimonial::query()->insert([
                [
                    'name' => 'Budi Santoso',
                    'role' => 'Ketua RW 05',
                    'quote' => 'Program perbaikan saluran air dan penerangan jalan sangat dirasakan manfaatnya oleh warga kami.',
                    'photo_path' => 'testimonials/budi-santoso.webp',
                    'is_published' => true,
                    'sort_order' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Siti Aminah',
                    'role' => 'Pelaku UMKM Lokal',
                    'quote' => 'Pelatihan pemasaran digital membantu usaha kami menjangkau lebih banyak pelanggan.',
                    'photo_path' => 'testimonials/siti-aminah.webp',
                    'is_published' => true,
                    'sort_order' => 2,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Hendra Wijaya',
                    'role' => 'Penggerak Komunitas Pemuda',
                    'quote' => 'Ruang dialog yang terbuka membuat usulan anak muda untuk kegiatan sosial dan literasi daerah benar-benar didengar dan ditindaklanjuti.',
                    'photo_path' => 'testimonials/hendra-wijaya.webp',
                    'is_published' => true,
                    'sort_order' => 3,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        KerjaKonkrit::query()->firstOrCreate(
            ['slug' => 'revitalisasi-drainase-dan-penerangan-lingkungan'],
            [
                'title' => 'Revitalisasi Drainase dan Penerangan Lingkungan',
                'category' => 'Infrastruktur',
                'summary' => 'Perbaikan saluran air sepanjang 1,2 km dan pemasangan lampu penerangan jalan tenaga surya.',
                'content' => '<p>Program revitalisasi drainase dilakukan bersama warga untuk mengurangi risiko genangan saat musim hujan sekaligus meningkatkan keamanan lingkungan di malam hari.</p>',
                'social_caption' => 'Revitalisasi drainase dan pemasangan lampu jalan tenaga surya telah selesai dilaksanakan bersama warga. #KerjaKonkrit #Infrastruktur',
                'auto_post_fb' => false,
                'auto_post_ig' => false,
                'is_published' => true,
                'published_at' => now()->subDays(3),
            ],
        );

        KerjaKonkrit::query()->firstOrCreate(
            ['slug' => 'pelatihan-digitalisasi-umkm-warga'],
            [
                'title' => 'Pelatihan Digitalisasi UMKM Warga',
                'category' => 'Ekonomi & UMKM',
                'summary' => 'Pendampingan pembuatan katalog digital, foto produk, dan pencatatan keuangan untuk 50 pelaku UMKM.',
                'content' => '<p>Sebanyak 50 pelaku UMKM mengikuti pelatihan praktis untuk meningkatkan daya saing produk lokal di pasar daring.</p>',
                'social_caption' => '50 pelaku UMKM lokal mengikuti pelatihan digitalisasi produk dan pemasaran daring. #KerjaKonkrit #UMKM',
                'auto_post_fb' => false,
                'auto_post_ig' => false,
                'is_published' => true,
                'published_at' => now()->subDay(),
            ],
        );

        if (Schedule::query()->count() === 0) {
            Schedule::query()->insert([
                [
                    'title' => 'Dialog Terbuka & Serap Aspirasi Warga',
                    'description' => 'Pertemuan rutin mendengar masukan warga terkait pelayanan publik dan program lingkungan.',
                    'event_date' => now()->addDays(7)->toDateString(),
                    'start_time' => '09:00:00',
                    'end_time' => '11:30:00',
                    'location' => 'Balai Warga Kecamatan',
                    'status' => Schedule::STATUS_UPCOMING,
                    'is_published' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'Kunjungan Sentra UMKM & Koperasi',
                    'description' => 'Peninjauan hasil pendampingan UMKM dan diskusi akses permodalan.',
                    'event_date' => now()->subDays(5)->toDateString(),
                    'start_time' => '13:30:00',
                    'end_time' => '16:00:00',
                    'location' => 'Gedung Koperasi Daerah',
                    'status' => Schedule::STATUS_COMPLETED,
                    'is_published' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (Aspiration::query()->count() === 0) {
            Aspiration::query()->create([
                'sender_name' => 'Ahmad Fauzi',
                'contact' => '0813-1234-5678',
                'category' => 'Infrastruktur',
                'subject' => 'Usulan Penambahan Lampu Jalan di Gang Melati',
                'message' => 'Mohon dapat dibantu penambahan 2 titik lampu penerangan jalan di area Gang Melati karena cukup gelap pada malam hari.',
                'status' => Aspiration::STATUS_NEW,
            ]);
        }

        Gagasan::query()->firstOrCreate(
            ['slug' => 'mendorong-umkm-daerah-naik-kelas-lewat-ekosistem-digital'],
            [
                'title' => 'Mendorong UMKM Daerah Naik Kelas Lewat Ekosistem Digital',
                'topic' => 'Ekonomi Daerah',
                'excerpt' => 'Digitalisasi bukan sekadar berjualan di media sosial, tetapi membangun rantai pasok, kemasan, dan akses pembiayaan yang berpihak pada pelaku usaha kecil.',
                'content' => '<p>Pelaku UMKM di daerah memiliki produk yang kuat secara kualitas, namun sering kali terkendala pada distribusi, pencatatan keuangan, dan akses pasar di luar wilayahnya.</p><h2>Langkah yang Dibutuhkan</h2><p>Kolaborasi antara komunitas lokal, pendamping usaha, dan kebijakan pemerintah daerah diperlukan untuk menyediakan pelatihan praktis, standardisasi kemasan, serta pengurangan hambatan logistik lintas kabupaten.</p>',
                'reading_time_minutes' => 4,
                'is_published' => true,
                'published_at' => now()->subDays(2),
            ],
        );

        Gagasan::query()->firstOrCreate(
            ['slug' => 'pemerataan-akses-pendidikan-di-wilayah-pinggiran'],
            [
                'title' => 'Pemerataan Akses Pendidikan di Wilayah Pinggiran',
                'topic' => 'Pendidikan',
                'excerpt' => 'Jarak tempuh, biaya transportasi, dan ketersediaan bahan bacaan menjadi faktor krusial yang menentukan keberlanjutan belajar anak-anak di daerah.',
                'content' => '<p>Setiap anak berhak mendapatkan akses pendidikan yang layak tanpa terhambat kondisi geografis. Di banyak wilayah pinggiran, tantangan terbesar bukan hanya gedung sekolah, melainkan biaya perjalanan dan akses literasi.</p><h2>Fokus Solusi</h2><p>Program perpustakaan bergilir, beasiswa transportasi pelajar, dan penguatan peran komite sekolah dapat menjadi jembatan nyata untuk memperkecil kesenjangan pendidikan antarwilayah.</p>',
                'reading_time_minutes' => 3,
                'is_published' => true,
                'published_at' => now()->subDays(6),
            ],
        );
    }
}
