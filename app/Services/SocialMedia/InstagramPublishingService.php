<?php

namespace App\Services\SocialMedia;

use App\Models\SocialMediaAccount;
use RuntimeException;

class InstagramPublishingService
{
    public function __construct(
        private readonly MetaApiClient $client,
    ) {}

    /**
     * Publish to an Instagram Business Account (3-step flow:
     * create container -> poll status until FINISHED -> publish container).
     *
     * @return array{external_post_id: string, permalink: ?string}
     */
    public function publish(
        SocialMediaAccount $account,
        string $caption,
        ?string $imageUrl = null,
        int $maxPollAttempts = 6,
        int $pollDelaySeconds = 2,
    ): array {
        if (! $imageUrl) {
            throw new RuntimeException('Instagram Business mewajibkan gambar publik (JPEG) untuk publikasi konten.');
        }

        $igAccountId = $account->external_account_id;
        $accessToken = (string) $account->access_token;

        // Step 1: Create media container
        $container = $this->client->post("{$igAccountId}/media", [
            'image_url' => $imageUrl,
            'caption' => $caption,
        ], $accessToken);

        $containerId = (string) ($container['id'] ?? '');

        if ($containerId === '') {
            throw new RuntimeException('Instagram API gagal membuat media container.');
        }

        // Step 2: Poll container status until FINISHED
        $this->waitForContainerReady($containerId, $accessToken, $maxPollAttempts, $pollDelaySeconds);

        // Step 3: Publish media container
        $published = $this->client->post("{$igAccountId}/media_publish", [
            'creation_id' => $containerId,
        ], $accessToken);

        $mediaId = (string) ($published['id'] ?? '');

        if ($mediaId === '') {
            throw new RuntimeException('Instagram API tidak mengembalikan ID media setelah publish.');
        }

        // Best-effort permalink fetch
        $permalink = null;

        try {
            $details = $this->client->get($mediaId, ['fields' => 'permalink'], $accessToken);
            $permalink = $details['permalink'] ?? null;
        } catch (\Throwable) {
            // Keep permalink null if lookup fails
        }

        return [
            'external_post_id' => $mediaId,
            'permalink' => $permalink,
        ];
    }

    private function waitForContainerReady(
        string $containerId,
        string $accessToken,
        int $maxAttempts,
        int $delaySeconds,
    ): void {
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $status = $this->client->get($containerId, [
                'fields' => 'status_code,status',
            ], $accessToken);

            $code = strtoupper((string) ($status['status_code'] ?? 'FINISHED'));

            if ($code === 'FINISHED' || $code === 'PUBLISHED') {
                return;
            }

            if ($code === 'ERROR' || $code === 'EXPIRED') {
                $detail = (string) ($status['status'] ?? $code);
                throw new RuntimeException("Instagram media container gagal diproses: {$detail}");
            }

            if ($attempt < $maxAttempts && $delaySeconds > 0) {
                sleep($delaySeconds);
            }
        }

        throw new RuntimeException('Instagram media container melewati batas waktu pemrosesan.');
    }
}
