<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Re-encodes uploads as WebP. That keeps pages fast and drops hidden data such as GPS location. */
class ImageStore
{
    public static function put(UploadedFile $file, string $folder, int $maxWidth = 1600): string
    {
        $image = imagecreatefromstring((string) $file->getContent());

        if (! $image instanceof GdImage) {
            throw new RuntimeException('The image could not be read.');
        }

        $image = self::upright($image, $file);

        if (imagesx($image) > $maxWidth) {
            $image = imagescale($image, $maxWidth) ?: $image;
        }

        imagepalettetotruecolor($image);
        ob_start();
        imagewebp($image, null, 82);
        $path = "{$folder}/".Str::random(32).'.webp';
        Storage::disk('public')->put($path, (string) ob_get_clean());

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Phones save sideways photos with a rotation note, which WebP conversion would lose. */
    private static function upright(GdImage $image, UploadedFile $file): GdImage
    {
        if ($file->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($file->getRealPath());
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }
}
