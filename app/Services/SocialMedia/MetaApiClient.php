<?php

namespace App\Services\SocialMedia;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MetaApiClient
{
    public const OAUTH_SCOPES = [
        'pages_show_list',
        'pages_read_engagement',
        'pages_manage_posts',
        'instagram_basic',
        'instagram_content_publish',
    ];

    public function isConfigured(): bool
    {
        return filled(config('services.meta.app_id'))
            && filled(config('services.meta.app_secret'));
    }

    public function graphVersion(): string
    {
        return (string) config('services.meta.graph_version', 'v22.0');
    }

    public function baseUrl(): string
    {
        return 'https://graph.facebook.com/' . $this->graphVersion();
    }

    public function redirectUri(): string
    {
        return (string) (config('services.meta.redirect_uri') ?: route('meta.oauth.callback'));
    }

    public function buildOAuthUrl(string $state): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Kredensial Meta App (META_APP_ID / META_APP_SECRET) belum dikonfigurasi di .env.');
        }

        $query = http_build_query([
            'client_id' => config('services.meta.app_id'),
            'redirect_uri' => $this->redirectUri(),
            'state' => $state,
            'scope' => implode(',', self::OAUTH_SCOPES),
            'response_type' => 'code',
        ]);

        return 'https://www.facebook.com/' . $this->graphVersion() . '/dialog/oauth?' . $query;
    }

    /**
     * @return array<string, mixed>
     */
    public function exchangeCodeForToken(string $code): array
    {
        return $this->handleResponse(
            Http::timeout(20)->get($this->baseUrl() . '/oauth/access_token', [
                'client_id' => config('services.meta.app_id'),
                'client_secret' => config('services.meta.app_secret'),
                'redirect_uri' => $this->redirectUri(),
                'code' => $code,
            ]),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function exchangeForLongLivedToken(string $shortLivedToken): array
    {
        return $this->handleResponse(
            Http::timeout(20)->get($this->baseUrl() . '/oauth/access_token', [
                'grant_type' => 'fb_exchange_token',
                'client_id' => config('services.meta.app_id'),
                'client_secret' => config('services.meta.app_secret'),
                'fb_exchange_token' => $shortLivedToken,
            ]),
        );
    }

    /**
     * Fetch Facebook Pages managed by the user along with any linked Instagram Business Account.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getManagedPages(string $userAccessToken): array
    {
        $response = $this->get('me/accounts', [
            'fields' => 'id,name,access_token,instagram_business_account{id,username,name}',
        ], $userAccessToken);

        return $response['data'] ?? [];
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $endpoint, array $query, string $accessToken): array
    {
        $url = $this->baseUrl() . '/' . ltrim($endpoint, '/');

        return $this->handleResponse(
            Http::timeout(25)->get($url, array_merge($query, [
                'access_token' => $accessToken,
            ])),
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function post(string $endpoint, array $payload, string $accessToken): array
    {
        $url = $this->baseUrl() . '/' . ltrim($endpoint, '/');

        return $this->handleResponse(
            Http::timeout(30)->asForm()->post($url, array_merge($payload, [
                'access_token' => $accessToken,
            ])),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function handleResponse(Response $response): array
    {
        $json = $response->json();

        if (! $response->successful() || isset($json['error'])) {
            $message = data_get($json, 'error.message')
                ?: $response->body()
                ?: 'Meta Graph API request failed.';
            $code = data_get($json, 'error.code');
            $suffix = $code ? " (code: {$code})" : '';

            throw new RuntimeException("Meta Graph API error: {$message}{$suffix}");
        }

        return is_array($json) ? $json : [];
    }
}
