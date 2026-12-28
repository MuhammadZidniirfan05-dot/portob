<?php

namespace App\Services\SocialMedia;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SocialMediaImageService
{
    /**
     * Convert a stored image (e.g. WebP/PNG) into a Meta-compatible JPEG on the public disk
     * and return its public URL.
     */
    public function preparePublicJpegUrl(?string $relativePath, string $disk = 'public'): ?string
    {
        if (! $relativePath) {
            return null;
        }

        $storage = Storage::disk($disk);

        if (! $storage->exists($relativePath)) {
            throw new RuntimeException("File gambar tidak ditemukan di storage: {$relativePath}");
        }

        if (Str::endsWith(strtolower($relativePath), ['.jpg', '.jpeg'])) {
            return $this->toPublicUrl($relativePath, $disk);
        }

        if (! function_exists('imagejpeg')) {
            throw new RuntimeException('Ekstensi PHP GD (imagejpeg) tidak tersedia untuk konversi JPEG Meta.');
        }

        $fullPath = $storage->path($relativePath);
        $mime = strtolower((string) ($storage->mimeType($relativePath) ?: @mime_content_type($fullPath)));

        $source = match ($mime) {
            'image/webp' => @imagecreatefromwebp($fullPath),
            'image/png' => @imagecreatefrompng($fullPath),
            'image/gif' => @imagecreatefromgif($fullPath),
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($fullPath),
            default => false,
        };

        if (! $source instanceof GdImage) {
            throw new RuntimeException("Gagal membaca gambar sumber untuk konversi JPEG: {$relativePath}");
        }

        $width = imagesx($source);
        $height = imagesy($source);

        $canvas = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $white);
        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);

        imagedestroy($source);

        try {
            ob_start();
            $encoded = imagejpeg($canvas, null, 90);
            $jpegBinary = ob_get_clean();

            if (! $encoded || $jpegBinary === false) {
                throw new RuntimeException('Gagal mengonversi gambar ke format JPEG.');
            }

            $baseName = pathinfo($relativePath, PATHINFO_FILENAME);
            $jpegPath = 'social-media/' . $baseName . '.jpg';

            $storage->put($jpegPath, $jpegBinary);

            return $this->toPublicUrl($jpegPath, $disk);
        } finally {
            imagedestroy($canvas);
        }
    }

    private function toPublicUrl(string $relativePath, string $disk): string
    {
        $url = Storage::disk($disk)->url($relativePath);

        if (Str::startsWith($url, ['http://', 'https://'])) {
            return $url;
        }

        return rtrim((string) config('app.url'), '/') . '/' . ltrim($url, '/');
    }
}
