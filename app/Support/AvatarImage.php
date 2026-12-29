<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AvatarImage
{
    private const SIZE = 256;

    /**
     * Store the upload on the public disk as a square WebP, which also drops its metadata.
     * Without GD the file is stored as it is.
     *
     * @return string|null The stored path, or null when the image cannot be read.
     */
    public static function store(UploadedFile $file): ?string
    {
        if (! function_exists('imagewebp')) {
            return $file->store('avatars', 'public') ?: null;
        }

        $source = @imagecreatefromstring($file->getContent());

        if ($source === false) {
            return null;
        }

        $side = min(imagesx($source), imagesy($source));

        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagealphablending($square, false);
        imagesavealpha($square, true);
        imagecopyresampled(
            $square, $source, 0, 0,
            intdiv(imagesx($source) - $side, 2), intdiv(imagesy($source) - $side, 2),
            self::SIZE, self::SIZE, $side, $side,
        );

        // Rotating the finished square gives the same picture without a second full-size copy.
        $square = self::upright($square, $file);
        imagesavealpha($square, true);

        ob_start();
        imagewebp($square, null, 85);
        $path = 'avatars/'.Str::random(40).'.webp';
        Storage::disk('public')->put($path, ob_get_clean());

        return $path;
    }

    /** Apply the rotation a camera only noted in the metadata. */
    private static function upright(\GdImage $image, UploadedFile $file): \GdImage
    {
        if ($file->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($file->getRealPath());

        $orientation = (int) ($exif['Orientation'] ?? 1);

        // 2, 4, 5 and 7 are mirrored; the rest of each is a plain rotation.
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            6, 7 => -90,
            5, 8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : imagerotate($image, $angle, 0);
    }
}
