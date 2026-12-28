<?php

namespace App\Services\SocialMedia;

use App\Models\SocialMediaAccount;
use RuntimeException;

class FacebookPublishingService
{
    public function __construct(
        private readonly MetaApiClient $client,
    ) {}

    /**
     * Publish to a Facebook Page (1-step flow: /{pageId}/photos or /{pageId}/feed).
     *
     * @return array{external_post_id: string, permalink: ?string}
     */
    public function publish(
        SocialMediaAccount $account,
        string $caption,
        ?string $imageUrl = null,
    ): array {
        $pageId = $account->external_account_id;
        $accessToken = (string) $account->access_token;

        if ($imageUrl) {
            $response = $this->client->post("{$pageId}/photos", [
                'url' => $imageUrl,
                'caption' => $caption,
                'published' => 'true',
            ], $accessToken);

            $postId = (string) ($response['post_id'] ?? $response['id'] ?? '');
        } else {
            $response = $this->client->post("{$pageId}/feed", [
                'message' => $caption,
            ], $accessToken);

            $postId = (string) ($response['id'] ?? '');
        }

        if ($postId === '') {
            throw new RuntimeException('Facebook Page API tidak mengembalikan ID postingan.');
        }

        return [
            'external_post_id' => $postId,
            'permalink' => 'https://www.facebook.com/' . $postId,
        ];
    }
}
