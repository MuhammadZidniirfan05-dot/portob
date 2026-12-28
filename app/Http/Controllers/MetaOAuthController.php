<?php

namespace App\Http\Controllers;

use App\Filament\Pages\SocialMediaSettings;
use App\Models\SocialMediaAccount;
use App\Services\SocialMedia\MetaApiClient;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class MetaOAuthController extends Controller
{
    private const STATE_SESSION_KEY = 'meta_oauth_state';

    public function __construct(
        private readonly MetaApiClient $metaClient,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->metaClient->isConfigured()) {
            Notification::make()
                ->title('Meta App belum dikonfigurasi')
                ->body('Isi META_APP_ID dan META_APP_SECRET di file .env terlebih dahulu.')
                ->warning()
                ->send();

            return redirect()->to(SocialMediaSettings::getUrl());
        }

        $state = Str::random(40);
        $request->session()->put(self::STATE_SESSION_KEY, $state);

        return redirect()->away($this->metaClient->buildOAuthUrl($state));
    }

    public function callback(Request $request): RedirectResponse
    {
        $settingsUrl = SocialMediaSettings::getUrl();

        if ($request->filled('error')) {
            Notification::make()
                ->title('Otorisasi Meta dibatalkan')
                ->body((string) ($request->string('error_description') ?: $request->string('error')))
                ->warning()
                ->send();

            return redirect()->to($settingsUrl);
        }

        $expectedState = (string) $request->session()->pull(self::STATE_SESSION_KEY, '');
        $providedState = (string) $request->string('state');

        if ($expectedState === '' || ! hash_equals($expectedState, $providedState)) {
            Notification::make()
                ->title('Sesi OAuth tidak valid')
                ->body('Silakan ulangi proses penautan akun Facebook & Instagram.')
                ->danger()
                ->send();

            return redirect()->to($settingsUrl);
        }

        $code = (string) $request->string('code');

        if ($code === '') {
            Notification::make()
                ->title('Kode otorisasi tidak ditemukan')
                ->danger()
                ->send();

            return redirect()->to($settingsUrl);
        }

        try {
            $shortTokenResponse = $this->metaClient->exchangeCodeForToken($code);
            $shortLivedToken = (string) ($shortTokenResponse['access_token'] ?? '');

            $longTokenResponse = $this->metaClient->exchangeForLongLivedToken($shortLivedToken);
            $userAccessToken = (string) ($longTokenResponse['access_token'] ?? $shortLivedToken);
            $expiresIn = isset($longTokenResponse['expires_in']) ? (int) $longTokenResponse['expires_in'] : null;
            $tokenExpiresAt = $expiresIn ? now()->addSeconds($expiresIn) : null;

            $pages = $this->metaClient->getManagedPages($userAccessToken);

            $connectedCount = 0;

            foreach ($pages as $page) {
                $pageId = (string) ($page['id'] ?? '');
                $pageToken = (string) ($page['access_token'] ?? '');

                if ($pageId === '' || $pageToken === '') {
                    continue;
                }

                SocialMediaAccount::query()->updateOrCreate(
                    [
                        'platform' => SocialMediaAccount::PLATFORM_FACEBOOK,
                        'external_account_id' => $pageId,
                    ],
                    [
                        'account_name' => (string) ($page['name'] ?? "Facebook Page {$pageId}"),
                        'access_token' => $pageToken,
                        'token_expires_at' => $tokenExpiresAt,
                        'is_active' => true,
                        'metadata' => [
                            'page_id' => $pageId,
                            'page_name' => $page['name'] ?? null,
                        ],
                    ],
                );
                $connectedCount++;

                $igAccount = $page['instagram_business_account'] ?? null;

                if (is_array($igAccount) && ! empty($igAccount['id'])) {
                    $igId = (string) $igAccount['id'];
                    $igName = (string) ($igAccount['username'] ?? $igAccount['name'] ?? "Instagram {$igId}");

                    SocialMediaAccount::query()->updateOrCreate(
                        [
                            'platform' => SocialMediaAccount::PLATFORM_INSTAGRAM,
                            'external_account_id' => $igId,
                        ],
                        [
                            'account_name' => $igName,
                            'access_token' => $pageToken,
                            'token_expires_at' => $tokenExpiresAt,
                            'is_active' => true,
                            'metadata' => [
                                'ig_id' => $igId,
                                'username' => $igAccount['username'] ?? null,
                                'linked_page_id' => $pageId,
                                'linked_page_name' => $page['name'] ?? null,
                            ],
                        ],
                    );
                    $connectedCount++;
                }
            }

            if ($connectedCount === 0) {
                Notification::make()
                    ->title('Tidak ada Facebook Page ditemukan')
                    ->body('Pastikan akun Facebook Anda mengelola minimal satu Facebook Page dan telah memberikan izin yang diminta.')
                    ->warning()
                    ->send();
            } else {
                Notification::make()
                    ->title('Akun Media Sosial berhasil ditautkan')
                    ->body("{$connectedCount} akun (Facebook Page / Instagram Business) berhasil disimpan dengan token terenkripsi.")
                    ->success()
                    ->send();
            }
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal menautkan akun Meta')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }

        return redirect()->to($settingsUrl);
    }
}
