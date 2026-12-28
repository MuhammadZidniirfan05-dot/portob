<?php

namespace App\Services\SocialMedia;

use App\Jobs\PublishSocialMediaPostJob;
use App\Models\KerjaKonkrit;
use App\Models\SocialMediaAccount;
use App\Models\SocialMediaPost;
use App\Services\CaptionGeneratorService;
use RuntimeException;
use Throwable;

class PublishingMediaService
{
    public function __construct(
        private readonly FacebookPublishingService $facebookService,
        private readonly InstagramPublishingService $instagramService,
        private readonly SocialMediaImageService $imageService,
        private readonly CaptionGeneratorService $captionGenerator,
    ) {}

    /**
     * Queue auto-post jobs for enabled platforms on a published KerjaKonkrit record.
     *
     * @return array<int, SocialMediaPost>
     */
    public function dispatchForKerjaKonkrit(KerjaKonkrit $kerjaKonkrit): array
    {
        if (! $kerjaKonkrit->is_published) {
            return [];
        }

        $platforms = [];

        if ($kerjaKonkrit->auto_post_fb) {
            $platforms[] = SocialMediaAccount::PLATFORM_FACEBOOK;
        }

        if ($kerjaKonkrit->auto_post_ig) {
            $platforms[] = SocialMediaAccount::PLATFORM_INSTAGRAM;
        }

        $dispatched = [];

        foreach ($platforms as $platform) {
            $alreadyQueuedOrPublished = $kerjaKonkrit->socialMediaPosts()
                ->where('platform', $platform)
                ->whereIn('status', [
                    SocialMediaPost::STATUS_PENDING,
                    SocialMediaPost::STATUS_PROCESSING,
                    SocialMediaPost::STATUS_PUBLISHED,
                ])
                ->exists();

            if ($alreadyQueuedOrPublished) {
                continue;
            }

            $account = SocialMediaAccount::query()
                ->active()
                ->where('platform', $platform)
                ->latest()
                ->first();

            $caption = filled($kerjaKonkrit->social_caption)
                ? (string) $kerjaKonkrit->social_caption
                : $this->captionGenerator->buildFallback(
                    $kerjaKonkrit->title,
                    $kerjaKonkrit->category,
                    $kerjaKonkrit->summary,
                    $kerjaKonkrit->content,
                );

            if (! $account) {
                $dispatched[] = $kerjaKonkrit->socialMediaPosts()->create([
                    'social_media_account_id' => null,
                    'platform' => $platform,
                    'caption' => $caption,
                    'status' => SocialMediaPost::STATUS_FAILED,
                    'error_message' => 'Akun ' . ucfirst($platform) . ' aktif belum ditautkan. Hubungkan akun melalui menu Tautkan Medsos.',
                ]);

                continue;
            }

            $post = $kerjaKonkrit->socialMediaPosts()->create([
                'social_media_account_id' => $account->id,
                'platform' => $platform,
                'caption' => $caption,
                'status' => SocialMediaPost::STATUS_PENDING,
                'error_message' => null,
            ]);

            PublishSocialMediaPostJob::dispatch($post->id);

            $dispatched[] = $post;
        }

        return $dispatched;
    }

    /**
     * Reset a failed post and re-dispatch it to the queue.
     */
    public function retry(SocialMediaPost $post): SocialMediaPost
    {
        $account = $post->socialMediaAccount;

        if (! $account || ! $account->is_active) {
            $account = SocialMediaAccount::query()
                ->active()
                ->where('platform', $post->platform)
                ->latest()
                ->first();
        }

        $post->update([
            'social_media_account_id' => $account?->id,
            'status' => SocialMediaPost::STATUS_PENDING,
            'error_message' => null,
        ]);

        PublishSocialMediaPostJob::dispatch($post->id);

        return $post->fresh();
    }

    /**
     * Execute publishing for a single SocialMediaPost (invoked by PublishSocialMediaPostJob).
     */
    public function publishPost(SocialMediaPost $post): SocialMediaPost
    {
        $post->loadMissing(['kerjaKonkrit', 'socialMediaAccount']);

        $post->update([
            'status' => SocialMediaPost::STATUS_PROCESSING,
            'error_message' => null,
        ]);

        try {
            $account = $post->socialMediaAccount;

            if (! $account || ! $account->is_active) {
                throw new RuntimeException('Akun ' . ucfirst($post->platform) . ' aktif tidak ditemukan atau sudah dinonaktifkan.');
            }

            $kerjaKonkrit = $post->kerjaKonkrit;
            $imageUrl = $kerjaKonkrit?->image_path
                ? $this->imageService->preparePublicJpegUrl($kerjaKonkrit->image_path)
                : null;

            $caption = (string) ($post->caption ?: $kerjaKonkrit?->social_caption ?: $kerjaKonkrit?->title);

            $result = match ($post->platform) {
                SocialMediaAccount::PLATFORM_FACEBOOK => $this->facebookService->publish($account, $caption, $imageUrl),
                SocialMediaAccount::PLATFORM_INSTAGRAM => $this->instagramService->publish($account, $caption, $imageUrl),
                default => throw new RuntimeException("Platform media sosial tidak didukung: {$post->platform}"),
            };

            $post->update([
                'media_url' => $imageUrl,
                'external_post_id' => $result['external_post_id'],
                'permalink' => $result['permalink'],
                'status' => SocialMediaPost::STATUS_PUBLISHED,
                'error_message' => null,
                'published_at' => now(),
            ]);
        } catch (Throwable $e) {
            $post->update([
                'status' => SocialMediaPost::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ]);
        }

        return $post->fresh();
    }
}
