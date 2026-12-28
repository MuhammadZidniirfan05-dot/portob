<?php

namespace App\Jobs;

use App\Models\SocialMediaPost;
use App\Services\SocialMedia\PublishingMediaService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PublishSocialMediaPostJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public readonly int $socialMediaPostId,
    ) {}

    public function handle(PublishingMediaService $publishingService): void
    {
        $post = SocialMediaPost::query()->find($this->socialMediaPostId);

        if (! $post || $post->status === SocialMediaPost::STATUS_PUBLISHED) {
            return;
        }

        $publishingService->publishPost($post);
    }
}
