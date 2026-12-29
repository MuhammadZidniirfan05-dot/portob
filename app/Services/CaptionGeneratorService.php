<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class CaptionGeneratorService
{
    /**
     * Generate a social media caption using Gemini AI API, with automatic internal fallback.
     *
     * @return array{caption: string, source: 'gemini'|'fallback'}
     */
    public function generate(
        string $title,
        ?string $category = null,
        ?string $summary = null,
        ?string $content = null,
        ?string $articleUrl = null,
    ): array {
        $apiKey = (string) config('services.gemini.api_key');

        if ($apiKey !== '') {
            try {
                $aiCaption = $this->generateWithGemini($apiKey, $title, $category, $summary, $content, $articleUrl);

                if ($aiCaption !== '') {
                    if (filled($articleUrl) && ! str_contains($aiCaption, $articleUrl)) {
                        $aiCaption .= "\n\nBaca selengkapnya: {$articleUrl}";
                    }

                    return [
                        'caption' => $aiCaption,
                        'source' => 'gemini',
                    ];
                }
            } catch (Throwable) {
                // Fall back to deterministic internal generator
            }
        }

        return [
            'caption' => $this->buildFallback($title, $category, $summary, $content, $articleUrl),
            'source' => 'fallback',
        ];
    }

    public function buildFallback(
        string $title,
        ?string $category = null,
        ?string $summary = null,
        ?string $content = null,
        ?string $articleUrl = null,
    ): string {
        $excerpt = trim((string) $summary);

        if ($excerpt === '' && filled($content)) {
            $plain = preg_replace('/\s+/', ' ', strip_tags((string) $content));
            $excerpt = Str::limit(trim((string) $plain), 220);
        }

        $hashtags = ['#KerjaKonkrit'];

        if (filled($category)) {
            $tag = preg_replace('/[^A-Za-z0-9]/', '', Str::studly($category));
            if ($tag !== '') {
                $hashtags[] = '#'.$tag;
            }
        }

        $hashtags[] = '#UntukMasyarakat';

        $parts = array_filter([
            trim($title),
            $excerpt,
            filled($articleUrl) ? "Baca selengkapnya: {$articleUrl}" : null,
            implode(' ', array_unique($hashtags)),
        ]);

        return implode("\n\n", $parts);
    }

    private function generateWithGemini(
        string $apiKey,
        string $title,
        ?string $category,
        ?string $summary,
        ?string $content,
        ?string $articleUrl = null,
    ): string {
        $model = (string) config('services.gemini.model', 'gemini-2.5-flash');
        $plainContent = Str::limit(
            trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $content))),
            1500,
        );

        $rules = [
            '- Panjang 2-3 paragraf singkat.',
            '- Sertakan ajakan interaksi singkat kepada masyarakat.',
        ];

        if (filled($articleUrl)) {
            $rules[] = "- Sertakan tautan artikel persis seperti ini sebelum tagar: Baca selengkapnya: {$articleUrl}";
        }

        $rules[] = '- Akhiri dengan 3-5 tagar relevan termasuk #KerjaKonkrit.';
        $rules[] = '- Kembalikan hanya teks caption tanpa pembukaan/penutup tambahan.';

        $prompt = implode("\n", [
            'Buatkan caption media sosial (Facebook & Instagram) berbahasa Indonesia yang informatif, hangat, dan profesional untuk program kerja berikut.',
            'Aturan:',
            ...$rules,
            '',
            "Judul: {$title}",
            'Kategori: '.($category ?: 'Program Kerja'),
            'Ringkasan: '.($summary ?: '-'),
            'Isi: '.($plainContent ?: '-'),
        ]);

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $response = Http::timeout(20)->post($url, [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
        ]);

        if (! $response->successful()) {
            return '';
        }

        return trim((string) data_get($response->json(), 'candidates.0.content.parts.0.text', ''));
    }
}
