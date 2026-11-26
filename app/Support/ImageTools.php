<?php

namespace App\Support;

use RuntimeException;

/**
 * Shared GD helpers for user photos (check-ins, avatars). Re-encoding with GD drops all
 * metadata, including EXIF location, so stored photos never carry GPS coordinates.
 */
final class ImageTools
{
    /** Decode any image GD understands and apply its EXIF rotation. */
    public static function load(string $path): \GdImage
    {
        $image = @imagecreatefromstring((string) file_get_contents($path));
        if (!$image) {
            throw new RuntimeException('That file doesn’t look like a photo.');
        }

        if (function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
            $rotated = match ($orientation) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => null,
            };
            if ($rotated) {
                imagedestroy($image);
                $image = $rotated;
            }
        }

        return $image;
    }

    /** Shrink so the longest edge is at most $maxEdge (never upscales). */
    public static function fit(\GdImage $image, int $maxEdge): \GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, $maxEdge / max($w, $h));
        if ($scale >= 1) {
            return $image;
        }
        $resized = imagescale($image, (int) round($w * $scale), (int) round($h * $scale), IMG_BICUBIC);
        imagedestroy($image);

        return $resized;
    }

    /** Centre-crop to a square of $size × $size. */
    public static function square(\GdImage $image, int $size): \GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $side = min($w, $h);
        $out = imagecreatetruecolor($size, $size);
        // Transparent PNGs get a dark background instead of black artefacts.
        imagefill($out, 0, 0, imagecolorallocate($out, 17, 22, 30));
        imagecopyresampled($out, $image, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), $size, $size, $side, $side);
        imagedestroy($image);

        return $out;
    }

    public static function jpeg(\GdImage $image, int $quality = 82): string
    {
        ob_start();
        imagejpeg($image, null, $quality);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
