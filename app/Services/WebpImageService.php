<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class WebpImageService
{
    /**
     * Store an uploaded image as an optimized WebP file on the public disk.
     */
    public function storeAsWebp(
        UploadedFile $file,
        string $directory = 'uploads',
        int $quality = 82,
        int $maxWidth = 1600,
        string $disk = 'public',
    ): string {
        if (! function_exists('imagewebp')) {
            return $file->store($directory, $disk);
        }

        $sourcePath = $file->getRealPath();

        if (! $sourcePath || ! is_file($sourcePath)) {
            return $file->store($directory, $disk);
        }

        $image = $this->createGdImage($sourcePath, $file->getMimeType());

        if (! $image instanceof GdImage) {
            return $file->store($directory, $disk);
        }

        try {
            $image = $this->resizeIfNeeded($image, $maxWidth);

            $filename = trim($directory, '/') . '/' . Str::ulid() . '.webp';

            ob_start();
            $encoded = imagewebp($image, null, $quality);
            $webpBinary = ob_get_clean();

            if (! $encoded || $webpBinary === false) {
                throw new RuntimeException('Failed to encode image as WebP.');
            }

            Storage::disk($disk)->put($filename, $webpBinary);

            return $filename;
        } finally {
            imagedestroy($image);
        }
    }

    /**
     * Convert an existing stored image on disk to WebP and remove the original if extension changed.
     */
    public function convertStoredImageToWebp(
        ?string $relativePath,
        int $quality = 82,
        int $maxWidth = 1600,
        string $disk = 'public',
    ): ?string {
        if (! $relativePath || ! function_exists('imagewebp')) {
            return $relativePath;
        }

        $storage = Storage::disk($disk);

        if (! $storage->exists($relativePath)) {
            return $relativePath;
        }

        if (Str::endsWith(strtolower($relativePath), '.webp')) {
            return $relativePath;
        }

        $fullPath = $storage->path($relativePath);
        $mimeType = $storage->mimeType($relativePath) ?: null;
        $image = $this->createGdImage($fullPath, $mimeType);

        if (! $image instanceof GdImage) {
            return $relativePath;
        }

        try {
            $image = $this->resizeIfNeeded($image, $maxWidth);

            $directory = trim(dirname($relativePath), '.');
            $baseName = pathinfo($relativePath, PATHINFO_FILENAME);
            $newPath = ($directory !== '' ? $directory . '/' : '') . $baseName . '.webp';

            ob_start();
            $encoded = imagewebp($image, null, $quality);
            $webpBinary = ob_get_clean();

            if (! $encoded || $webpBinary === false) {
                return $relativePath;
            }

            $storage->put($newPath, $webpBinary);

            if ($newPath !== $relativePath) {
                $storage->delete($relativePath);
            }

            return $newPath;
        } finally {
            imagedestroy($image);
        }
    }

    private function createGdImage(string $path, ?string $mimeType): ?GdImage
    {
        $mime = strtolower((string) ($mimeType ?: @mime_content_type($path)));

        $image = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/gif' => @imagecreatefromgif($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => false,
        };

        if (! $image instanceof GdImage) {
            return null;
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        return $image;
    }

    private function resizeIfNeeded(GdImage $image, int $maxWidth): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width <= $maxWidth || $maxWidth <= 0) {
            return $image;
        }

        $ratio = $maxWidth / $width;
        $newWidth = $maxWidth;
        $newHeight = max(1, (int) round($height * $ratio));

        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);

        $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);

        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($image);

        return $resized;
    }
}
