<?php

namespace App\Money;

use Illuminate\Validation\ValidationException;

/**
 * Turns an uploaded receipt photo into a WebP no larger than MAX_SIDE on its
 * longest side. Re-encoding drops everything but the pixels (EXIF, GPS).
 */
class ReceiptImage
{
    public const MAX_SIDE = 2000;

    public const MIME_TYPE = 'image/webp';

    public function fromFile(string $path): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($path));
        if ($source === false) {
            throw ValidationException::withMessages(['image' => "That file isn't a photo we can read."]);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $image = imagecreatetruecolor($targetWidth, $targetHeight);
        imagecopyresampled($image, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        imagewebp($image, null, 80);

        return (string) ob_get_clean();
    }
}
