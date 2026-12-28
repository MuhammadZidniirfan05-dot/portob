# PRD: Website Portofolio & Profil Publik (Auto-Post Meta)

## 1. Ringkasan Produk
Website portofolio dan profil publik berbasis CMS yang menampilkan profil tokoh/individu, dokumentasi program kerja (**Kerja Konkrit**), jadwal kegiatan, testimoni, dan kanal aspirasi masyarakat. Fitur utamanya adalah **Auto-Post ke Facebook Page dan Instagram Business** langsung dari panel admin melalui **Meta Graph API**, dilengkapi generator caption otomatis berbasis **Gemini AI**.

---

## 2. Tech Stack & Dependensi

### A. Teknologi Utama
- **Backend Framework:** Laravel `^13.0` (PHP `^8.3`, produksi PHP `8.5.13`)
- **Admin Panel / CMS:** Filament `~5.0` (berbasis Livewire)
- **Frontend Framework:** Vue 3 (`^3.5.46`) + Inertia.js (`^3.0` / `@inertiajs/vue3 ^3.11.0`)
- **Styling & Asset Bundler:** Tailwind CSS `^4.3.5`, Vite `^7.0.7`
- **Database & Queue:** MySQL (`QUEUE_CONNECTION=database`), scheduler cron & systemd worker (`portfolio-queue.service`)
- **Pengolahan Gambar:** PHP GD (`imagewebp` untuk optimasi web, konversi JPEG khusus Meta Graph API)
- **Infrastruktur Produksi:** Ubuntu 24.04 LTS, Nginx, PHP-FPM 8.5, Cloudflare DNS & Cloudflare Tunnel (`cloudflared`) dengan HTTPS aktif

### B. Dependensi Backend (`composer.json`)
- **require:** `php (^8.3)`, `laravel/framework (^13.0)`, `filament/filament (~5.0)`, `inertiajs/inertia-laravel (^3.0)`, `symfony/html-sanitizer (^8.1)`, `laravel/tinker (^3.0)`
- **require-dev:** `phpunit/phpunit (^12.5.12)`, `fakerphp/faker (^1.23)`, `mockery/mockery (^1.6)`, `laravel/pint (^1.27)`, `laravel/pail (^1.2.5)`, `nunomaduro/collision (^8.6)`

### C. Dependensi Frontend (`package.json`)
- **dependencies:** `vue (^3.5.46)`, `@inertiajs/vue3 (^3.11.0)`, `dompurify (^3.5.0)`
- **devDependencies:** `vite (^7.0.7)`, `laravel-vite-plugin (^2.0.0)`, `@vitejs/plugin-vue (^6.0.11)`, `tailwindcss (^4.3.5)`, `@tailwindcss/vite (^4.3.5)`, `axios (^1.11.0)`, `concurrently (^9.0.1)`

### D. Integrasi Eksternal
- **Meta Graph API:** Publikasi otomatis konten Kerja Konkrit ke Facebook Page dan Instagram Business.
- **Gemini AI API:** Pembuatan caption media sosial otomatis (hybrid bersama fallback generator internal).
- **YouTube Embed & Google Maps Embed:** Video profil di Beranda dan peta lokasi di Tentang Saya.

---

## 3. Ruang Lingkup Fitur

### A. Sisi Publik (Vue 3 + Inertia.js)
1. **Beranda (`/`):** Hero section, ringkasan profil, *highlight* Kerja Konkrit terbaru, jadwal kegiatan terdekat, embed video YouTube (opsional), dan tombol cepat menuju Aspirasi.
2. **Tentang Saya (`/tentang-saya`):** Biografi (*rich text* aman via `SafeHtml.vue`), visi & misi, rekam jejak/pengalaman, serta peta lokasi (Google Maps Embed).
3. **Testimoni (`/testimoni`):** Daftar kutipan dukungan/ulasan (nama, jabatan/asal, foto, kutipan).
4. **Kerja Konkrit (`/kerja-konkrit` & `/kerja-konkrit/{slug}`):** Katalog dan halaman detail dokumentasi program kerja.
5. **Jadwal Kegiatan (`/jadwal-kegiatan`):** Daftar agenda mendatang dan yang telah selesai (tanggal, waktu, lokasi, status).
6. **Aspirasi (`/aspirasi`):** Form publik bagi pengunjung untuk mengirim masukan/keluhan (nama, kontak, kategori, subjek, pesan, lampiran opsional).

### B. Sisi Admin (Filament ~5.0)
1. **Pengaturan Profil & Beranda:** Edit data tunggal profil, hero, biografi, visi-misi, rekam jejak, dan embed YouTube/Maps.
2. **CRUD Testimoni & Jadwal Kegiatan:** Manajemen konten lengkap dengan status publikasi.
3. **CRUD Kerja Konkrit + Auto-Post:**
   - Tombol **Generate Caption AI** (Gemini AI API) dari isi artikel.
   - Opsi *toggle/checkbox* untuk menerbitkan otomatis ke Facebook Page dan/atau Instagram Business.
   - Panel riwayat status pengiriman (`pending`, `processing`, `published`, `failed`), *permalink* postingan, pesan error, dan tombol *Retry*.
4. **Kotak Masuk Aspirasi:** Melihat pesan masuk, mengubah status (`new`, `in_progress`, `resolved`), dan menambahkan catatan admin.
5. **Pengaturan Tautkan Medsos:**
   - Tombol **"Hubungkan Facebook & Instagram"** menggunakan **OAuth 2.0 Meta** (bukan input email & password manual).
   - Menampilkan status koneksi akun, nama FB Page & IG Business yang tertaut, serta masa berlaku token.

---

## 4. Mekanisme Auto-Post (Meta Graph API)
Menggunakan arsitektur layanan modular di `app/Services/SocialMedia/`:
- `MetaApiClient.php`
- `FacebookPublishingService.php`
- `InstagramPublishingService.php`
- `SocialMediaImageService.php`
- `PublishingMediaService.php`

**Alur Kerja:**
1. **Autentikasi:** OAuth 2.0 menyimpan `external_account_id` dan `access_token` (terenkripsi) di database.
2. **Media Publik:** Server Meta mengunduh gambar langsung via URL HTTPS publik (`https://domain.com/storage/...`) dalam format kompatibel (JPEG untuk IG/FB, WebP untuk tampilan web).
3. **Alur Facebook Page (1 Tahap):** `POST /{pageId}/photos` (dengan gambar) atau `POST /{pageId}/feed` (teks saja).
4. **Alur Instagram Business (3 Tahap):** Buat container (`POST /{igAccountId}/media`) → Cek status (`GET /{containerId}`) hingga `FINISHED` → Publish (`POST /{igAccountId}/media_publish`).
5. **Eksekusi Asinkron:** Seluruh proses pengiriman ke Meta dijalankan melalui Laravel Queue Job (`QUEUE_CONNECTION=database`) agar UI admin tidak *timeout*.

---

## 5. Rancangan Database (Konseptual)

### Daftar Tabel & Atribut Utama

| Nama Tabel | Fungsi | Kolom Utama |
| :--- | :--- | :--- |
| **`users`** | Akun admin Filament | `id`, `name`, `email`, `password` *(bawaan Laravel)* |
| **`profiles`** | Data tunggal Beranda & Tentang Saya | `id`, `full_name`, `tagline`, `hero_summary`, `hero_image_path`, `profile_photo_path`, `biography`, `vision`, `missions` (JSON), `track_records` (JSON), `youtube_embed_url`, `maps_embed_url`, `contact_email`, `contact_phone` |
| **`testimonials`** | Data testimoni publik | `id`, `name`, `role`, `photo_path`, `quote`, `is_published`, `sort_order` |
| **`kerja_konkrit`** | Artikel program kerja & sumber auto-post | `id`, `title`, `slug` (unique), `category`, `summary`, `content`, `image_path`, `social_caption`, `auto_post_fb`, `auto_post_ig`, `is_published`, `published_at` |
| **`schedules`** | Daftar jadwal kegiatan | `id`, `title`, `description`, `event_date`, `start_time`, `end_time`, `location`, `status` (`upcoming`/`completed`/`cancelled`), `is_published` |
| **`aspirations`** | Kotak masuk aspirasi warga | `id`, `sender_name`, `contact`, `category`, `subject`, `message`, `attachment_path`, `status` (`new`/`in_progress`/`resolved`), `admin_notes` |
| **`social_media_accounts`** | Kredensial akun FB & IG hasil OAuth | `id`, `platform` (`facebook`/`instagram`), `account_name`, `external_account_id`, `access_token` (encrypted), `token_expires_at`, `is_active`, `metadata` (JSON) |
| **`social_media_posts`** | Log distribusi auto-post ke Meta | `id`, `kerja_konkrit_id` (FK), `social_media_account_id` (FK), `platform`, `caption`, `media_url`, `external_post_id`, `permalink`, `status` (`pending`/`processing`/`published`/`failed`), `error_message`, `published_at` |

### Relasi Antar Tabel
- `kerja_konkrit` **1 : N** `social_media_posts` — Satu postingan Kerja Konkrit dapat memiliki banyak log distribusi (FB, IG, atau percobaan ulang).
- `social_media_accounts` **1 : N** `social_media_posts` — Satu akun medsos terhubung dapat menerbitkan banyak postingan.
- `profiles`, `testimonials`, `schedules`, dan `aspirations` berdiri independen.

---

## 6. Kriteria Keamanan & Teknis
- **Enkripsi Token:** Kolom `access_token` pada `social_media_accounts` wajib menggunakan *cast* `encrypted` di Model Laravel.
- **Sanitasi XSS:** Semua konten *rich text* (`biography`, `content`) disanitasi di backend (`symfony/html-sanitizer`) dan dirender di frontend melalui komponen `SafeHtml.vue` (`dompurify`).
- **Anti-Spam Aspirasi:** Form `/aspirasi` wajib dilengkapi *rate limiting* Laravel dan validasi ketat pada tipe/ukuran file lampiran.

---

## 7. Fase Pengerjaan (Task Breakdown)

### Fase 1: Inisialisasi Project & Database
- [ ] Setup Laravel 13, Filament 5, Inertia.js + Vue 3, Tailwind CSS 4, dan Vite 7.
- [ ] Konfigurasi koneksi MySQL dan `QUEUE_CONNECTION=database`.
- [ ] Buat migrasi, model, relasi, dan seeder awal untuk seluruh tabel (`profiles`, `testimonials`, `kerja_konkrit`, `schedules`, `aspirations`, `social_media_accounts`, `social_media_posts`).

### Fase 2: Panel Admin (Filament ~5.0)
- [ ] Buat halaman pengaturan tunggal untuk `profiles` (Beranda & Tentang Saya).
- [ ] Buat Filament Resources untuk `Testimonial`, `Schedule`, `Aspiration`, dan `KerjaKonkrit`.
- [ ] Implementasikan konversi gambar otomatis ke WebP (`PHP GD`) untuk tampilan web dan sanitasi HTML (`symfony/html-sanitizer`).

### Fase 3: Integrasi Meta Graph API & Gemini AI
- [ ] Implementasikan halaman **Tautkan Medsos** di Filament beserta `MetaOAuthController` (OAuth 2.0 Meta → simpan `external_account_id` & `access_token` terenkripsi).
- [ ] Implementasikan `MetaApiClient`, `FacebookPublishingService`, `InstagramPublishingService`, `SocialMediaImageService`, dan `PublishingMediaService`.
- [ ] Buat Laravel Queue Job untuk proses *auto-post* asinkron dari modul `KerjaKonkrit` + fitur *Retry* dan log status di Filament.
- [ ] Tambahkan tombol *Generate Caption AI* (Gemini AI API + fallback internal) di form `KerjaKonkrit`.

### Fase 4: Frontend Publik (Vue 3 + Inertia.js)
- [ ] Buat layout utama (Navbar: Beranda, Tentang Saya, Testimoni, Kerja Konkrit, Jadwal Kegiatan, Aspirasi + Footer) dan komponen `SafeHtml.vue`.
- [ ] Bangun seluruh halaman publik (`Home.vue`, `About.vue`, `Testimonials.vue`, `KerjaKonkrit/Index.vue`, `KerjaKonkrit/Show.vue`, `Schedules.vue`, `Aspirations.vue`).
- [ ] Hubungkan form Aspirasi dengan validasi, upload lampiran aman, dan *rate limiting*.

### Fase 5: Pengujian & Deployment
- [ ] Jalankan *automated testing* (PHPUnit) dan *code formatting* (`laravel/pint`).
- [ ] Deploy ke VPS Ubuntu 24.04 (Nginx, PHP-FPM 8.5, Cloudflare Tunnel HTTPS) dan aktifkan systemd worker `portfolio-queue.service`.
- [ ] Uji coba *end-to-end* OAuth Meta dan *auto-post* ke Facebook Page & Instagram Business pada domain publik HTTPS.