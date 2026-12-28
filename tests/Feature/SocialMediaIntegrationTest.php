<?php

namespace Tests\Feature;

use App\Jobs\PublishSocialMediaPostJob;
use App\Models\KerjaKonkrit;
use App\Models\SocialMediaAccount;
use App\Models\SocialMediaPost;
use App\Models\User;
use App\Services\CaptionGeneratorService;
use App\Services\SocialMedia\PublishingMediaService;
use App\Services\WebpImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SocialMediaIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_social_media_settings_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin/social-media-settings')
            ->assertOk()
            ->assertSee('Hubungkan Facebook')
            ->assertSee('Status Konfigurasi Meta App');
    }

    public function test_meta_oauth_callback_saves_encrypted_facebook_and_instagram_accounts(): void
    {
        config([
            'services.meta.app_id' => 'test-app-id',
            'services.meta.app_secret' => 'test-app-secret',
            'services.meta.graph_version' => 'v22.0',
        ]);

        Http::fake([
            'https://graph.facebook.com/v22.0/oauth/access_token*code=auth-code-123*' => Http::response([
                'access_token' => 'short-lived-token',
            ]),
            'https://graph.facebook.com/v22.0/oauth/access_token*fb_exchange_token=short-lived-token*' => Http::response([
                'access_token' => 'long-lived-user-token',
                'expires_in' => 5184000,
            ]),
            'https://graph.facebook.com/v22.0/me/accounts*' => Http::response([
                'data' => [
                    [
                        'id' => 'fb-page-111',
                        'name' => 'Halaman Resmi Tokoh',
                        'access_token' => 'super-secret-page-token',
                        'instagram_business_account' => [
                            'id' => 'ig-biz-222',
                            'username' => 'tokoh.resmi',
                            'name' => 'Tokoh Resmi',
                        ],
                    ],
                ],
            ]),
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['meta_oauth_state' => 'valid-state-token'])
            ->get('/admin/meta/callback?state=valid-state-token&code=auth-code-123');

        $response->assertRedirect('/admin/social-media-settings');

        $fbAccount = SocialMediaAccount::query()
            ->where('platform', SocialMediaAccount::PLATFORM_FACEBOOK)
            ->where('external_account_id', 'fb-page-111')
            ->first();

        $igAccount = SocialMediaAccount::query()
            ->where('platform', SocialMediaAccount::PLATFORM_INSTAGRAM)
            ->where('external_account_id', 'ig-biz-222')
            ->first();

        $this->assertNotNull($fbAccount);
        $this->assertNotNull($igAccount);
        $this->assertSame('super-secret-page-token', $fbAccount->access_token);
        $this->assertSame('super-secret-page-token', $igAccount->access_token);

        // Verify raw DB column is encrypted (not stored in plaintext)
        $rawToken = DB::table('social_media_accounts')
            ->where('id', $fbAccount->id)
            ->value('access_token');

        $this->assertNotSame('super-secret-page-token', $rawToken);
    }

    public function test_publishing_service_dispatches_jobs_and_publishes_to_fb_and_ig(): void
    {
        Storage::fake('public');
        Queue::fake();

        $fbAccount = SocialMediaAccount::query()->create([
            'platform' => SocialMediaAccount::PLATFORM_FACEBOOK,
            'account_name' => 'FB Page Uji',
            'external_account_id' => 'fb-999',
            'access_token' => 'fb-token-999',
            'is_active' => true,
        ]);

        $igAccount = SocialMediaAccount::query()->create([
            'platform' => SocialMediaAccount::PLATFORM_INSTAGRAM,
            'account_name' => 'ig.uji',
            'external_account_id' => 'ig-888',
            'access_token' => 'ig-token-888',
            'is_active' => true,
        ]);

        $webpPath = app(WebpImageService::class)->storeAsWebp(
            UploadedFile::fake()->image('program.png', 800, 600),
            'kerja-konkrit',
        );

        $kerjaKonkrit = KerjaKonkrit::query()->create([
            'title' => 'Program Perbaikan Jalan',
            'slug' => 'program-perbaikan-jalan',
            'category' => 'Infrastruktur',
            'content' => '<p>Jalan lingkungan selesai diperbaiki.</p>',
            'image_path' => $webpPath,
            'social_caption' => 'Jalan lingkungan selesai diperbaiki. #KerjaKonkrit',
            'auto_post_fb' => true,
            'auto_post_ig' => true,
            'is_published' => true,
            'published_at' => now(),
        ]);

        $service = app(PublishingMediaService::class);
        $posts = $service->dispatchForKerjaKonkrit($kerjaKonkrit);

        $this->assertCount(2, $posts);
        Queue::assertPushed(PublishSocialMediaPostJob::class, 2);

        Http::fake([
            'https://graph.facebook.com/v22.0/fb-999/photos' => Http::response([
                'id' => 'photo-1',
                'post_id' => 'fb-999_123456',
            ]),
            'https://graph.facebook.com/v22.0/ig-888/media' => Http::response([
                'id' => 'container-555',
            ]),
            'https://graph.facebook.com/v22.0/container-555*' => Http::response([
                'status_code' => 'FINISHED',
            ]),
            'https://graph.facebook.com/v22.0/ig-888/media_publish' => Http::response([
                'id' => 'ig-media-777',
            ]),
            'https://graph.facebook.com/v22.0/ig-media-777*' => Http::response([
                'permalink' => 'https://www.instagram.com/p/TEST777/',
            ]),
        ]);

        foreach ($posts as $post) {
            $updated = $service->publishPost($post);
            $this->assertSame(SocialMediaPost::STATUS_PUBLISHED, $updated->status);
            $this->assertNotNull($updated->external_post_id);
            $this->assertNotNull($updated->published_at);
            $this->assertStringEndsWith('.jpg', (string) $updated->media_url);
        }

        $igPost = $kerjaKonkrit->socialMediaPosts()
            ->where('platform', SocialMediaAccount::PLATFORM_INSTAGRAM)
            ->firstOrFail();

        $this->assertSame('https://www.instagram.com/p/TEST777/', $igPost->permalink);
        $this->assertSame($igAccount->id, $igPost->social_media_account_id);
        $this->assertSame($fbAccount->id, $kerjaKonkrit->socialMediaPosts()->where('platform', 'facebook')->firstOrFail()->social_media_account_id);
    }

    public function test_caption_generator_uses_gemini_and_falls_back_cleanly(): void
    {
        $generator = app(CaptionGeneratorService::class);

        // Fallback mode when GEMINI_API_KEY is empty
        config(['services.gemini.api_key' => '']);
        $fallback = $generator->generate('Bakti Sosial Warga', 'Sosial', 'Pembagian sembako untuk 100 keluarga.');
        $this->assertSame('fallback', $fallback['source']);
        $this->assertStringContainsString('#KerjaKonkrit', $fallback['caption']);
        $this->assertStringContainsString('Bakti Sosial Warga', $fallback['caption']);

        // Gemini mode when API key is configured
        config(['services.gemini.api_key' => 'fake-gemini-key', 'services.gemini.model' => 'gemini-2.5-flash']);
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Bakti sosial warga berjalan lancar! #KerjaKonkrit #Sosial'],
                            ],
                        ],
                    ],
                ],
            ]),
        ]);

        $aiResult = $generator->generate('Bakti Sosial Warga', 'Sosial', 'Pembagian sembako untuk 100 keluarga.');
        $this->assertSame('gemini', $aiResult['source']);
        $this->assertSame('Bakti sosial warga berjalan lancar! #KerjaKonkrit #Sosial', $aiResult['caption']);
    }
}
