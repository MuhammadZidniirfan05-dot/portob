<?php

namespace App\Http\Controllers;

use App\Models\Aspiration;
use App\Models\Gagasan;
use App\Models\KerjaKonkrit;
use App\Models\Profile;
use App\Models\Schedule;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicPageController extends Controller
{
    public function home(): Response
    {
        $profile = Profile::query()->first();

        $highlights = KerjaKonkrit::query()
            ->published()
            ->limit(3)
            ->get()
            ->map(fn (KerjaKonkrit $item): array => $this->formatKerjaKonkritCard($item));

        $upcomingSchedules = Schedule::query()
            ->published()
            ->where('status', Schedule::STATUS_UPCOMING)
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->limit(3)
            ->get()
            ->map(fn (Schedule $schedule): array => $this->formatSchedule($schedule));

        $testimonials = Testimonial::query()
            ->published()
            ->limit(3)
            ->get()
            ->map(fn (Testimonial $testimonial): array => $this->formatTestimonial($testimonial));

        $latestGagasan = Gagasan::query()
            ->published()
            ->limit(3)
            ->get()
            ->map(fn (Gagasan $item): array => $this->formatGagasanCard($item));

        $answeredAspirations = Aspiration::query()
            ->answered()
            ->limit(3)
            ->get()
            ->map(fn (Aspiration $item): array => [
                'id' => $item->id,
                'sender_name' => $item->sender_name,
                'category' => $item->category,
                'subject' => $item->subject,
                'message' => $item->message,
                'response' => $item->admin_notes,
                'responded_at' => $item->updated_at?->translatedFormat('d F Y'),
            ]);

        return Inertia::render('Home', [
            'profile' => $this->formatProfile($profile),
            'highlights' => $highlights,
            'latestGagasan' => $latestGagasan,
            'upcomingSchedules' => $upcomingSchedules,
            'testimonials' => $testimonials,
            'answeredAspirations' => $answeredAspirations,
        ]);
    }

    public function about(): Response
    {
        $profile = Profile::query()->first();

        return Inertia::render('About', [
            'profile' => $this->formatProfile($profile),
        ]);
    }

    public function testimonials(): Response
    {
        $testimonials = Testimonial::query()
            ->published()
            ->get()
            ->map(fn (Testimonial $testimonial): array => $this->formatTestimonial($testimonial));

        return Inertia::render('Testimonials', [
            'testimonials' => $testimonials,
        ]);
    }

    public function kerjaKonkritIndex(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $category = trim((string) $request->string('category'));

        $query = KerjaKonkrit::query()->published();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        $items = $query
            ->paginate(9)
            ->withQueryString()
            ->through(fn (KerjaKonkrit $item): array => $this->formatKerjaKonkritCard($item));

        $categories = KerjaKonkrit::query()
            ->where('is_published', true)
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->values();

        return Inertia::render('KerjaKonkrit/Index', [
            'items' => $items,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category' => $category,
            ],
        ]);
    }

    public function kerjaKonkritShow(string $slug): Response
    {
        $item = KerjaKonkrit::query()
            ->where('is_published', true)
            ->where('slug', $slug)
            ->firstOrFail();

        $related = KerjaKonkrit::query()
            ->published()
            ->whereKeyNot($item->id)
            ->limit(3)
            ->get()
            ->map(fn (KerjaKonkrit $relatedItem): array => $this->formatKerjaKonkritCard($relatedItem));

        return Inertia::render('KerjaKonkrit/Show', [
            'item' => [
                ...$this->formatKerjaKonkritCard($item),
                'content' => $item->content,
            ],
            'related' => $related,
        ]);
    }

    public function schedules(): Response
    {
        $schedules = Schedule::query()
            ->published()
            ->orderByDesc('event_date')
            ->orderBy('start_time')
            ->get()
            ->map(fn (Schedule $schedule): array => $this->formatSchedule($schedule));

        return Inertia::render('Schedules', [
            'schedules' => $schedules,
        ]);
    }

    public function gagasanIndex(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $topic = trim((string) $request->string('topic'));

        $query = Gagasan::query()->published();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%")
                    ->orWhere('topic', 'like', "%{$search}%");
            });
        }

        if ($topic !== '') {
            $query->where('topic', $topic);
        }

        $items = $query
            ->paginate(9)
            ->withQueryString()
            ->through(fn (Gagasan $item): array => $this->formatGagasanCard($item));

        $topics = Gagasan::query()
            ->where('is_published', true)
            ->whereNotNull('topic')
            ->where('topic', '!=', '')
            ->distinct()
            ->orderBy('topic')
            ->pluck('topic')
            ->values();

        return Inertia::render('Gagasan/Index', [
            'items' => $items,
            'topics' => $topics,
            'filters' => [
                'search' => $search,
                'topic' => $topic,
            ],
        ]);
    }

    public function gagasanShow(string $slug): Response
    {
        $item = Gagasan::query()
            ->where('is_published', true)
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Gagasan::query()
            ->published()
            ->whereKeyNot($item->id)
            ->limit(3)
            ->get()
            ->map(fn (Gagasan $relatedItem): array => $this->formatGagasanCard($relatedItem));

        return Inertia::render('Gagasan/Show', [
            'item' => [
                ...$this->formatGagasanCard($item),
                'content' => $item->content,
            ],
            'related' => $related,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatGagasanCard(Gagasan $item): array
    {
        return [
            'id' => $item->id,
            'title' => $item->title,
            'slug' => $item->slug,
            'topic' => $item->topic,
            'excerpt' => $item->excerpt,
            'cover_image_url' => $this->storageUrl($item->cover_image_path),
            'reading_time_minutes' => $item->reading_time_minutes,
            'published_at' => $item->published_at?->translatedFormat('d F Y'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatProfile(?Profile $profile): array
    {
        return [
            'full_name' => $profile?->full_name ?? 'Profil Publik',
            'tagline' => $profile?->tagline,
            'hero_summary' => $profile?->hero_summary,
            'hero_image_url' => $this->storageUrl($profile?->hero_image_path),
            'profile_photo_url' => $this->storageUrl($profile?->profile_photo_path),
            'biography' => $profile?->biography,
            'vision' => $profile?->vision,
            'missions' => $profile?->missions ?? [],
            'track_records' => $profile?->track_records ?? [],
            'youtube_embed_url' => $this->normalizeYoutubeEmbedUrl($profile?->youtube_embed_url),
            'maps_embed_url' => $profile?->maps_embed_url,
            'contact_email' => $profile?->contact_email,
            'contact_phone' => $profile?->contact_phone,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatKerjaKonkritCard(KerjaKonkrit $item): array
    {
        return [
            'id' => $item->id,
            'title' => $item->title,
            'slug' => $item->slug,
            'category' => $item->category,
            'summary' => $item->summary,
            'image_url' => $this->storageUrl($item->image_path),
            'published_at' => $item->published_at?->translatedFormat('d F Y'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSchedule(Schedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'title' => $schedule->title,
            'description' => $schedule->description,
            'event_date' => $schedule->event_date?->translatedFormat('d F Y'),
            'event_date_iso' => $schedule->event_date?->toDateString(),
            'start_time' => $schedule->start_time ? substr($schedule->start_time, 0, 5) : null,
            'end_time' => $schedule->end_time ? substr($schedule->end_time, 0, 5) : null,
            'location' => $schedule->location,
            'status' => $schedule->status,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTestimonial(Testimonial $testimonial): array
    {
        return [
            'id' => $testimonial->id,
            'name' => $testimonial->name,
            'role' => $testimonial->role,
            'photo_url' => $this->storageUrl($testimonial->photo_path),
            'quote' => $testimonial->quote,
        ];
    }

    private function storageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return '/storage/'.ltrim($path, '/');
    }

    private function normalizeYoutubeEmbedUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([A-Za-z0-9_-]{6,})/', $url, $matches)) {
            return 'https://www.youtube.com/embed/'.$matches[1];
        }

        return $url;
    }
}
