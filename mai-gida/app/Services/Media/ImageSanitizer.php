<?php

declare(strict_types=1);

namespace App\Services\Media;

use Illuminate\Validation\ValidationException;

/**
 * Re-encodes an uploaded listing photo so no EXIF, GPS or other metadata survives, and reads its size. Imagick is preferred
 * (it also applies the camera's rotation before the tag is dropped), GD is the fallback. With neither, the bytes are kept as
 * sent and any image that carries an EXIF block is refused, because it may hold a GPS fix we cannot remove.
 *
 * shortcut: the no-library path refuses every EXIF image, not only those with a GPS tag; add an EXIF parser if a host ever
 * runs without GD and Imagick.
 */
final class ImageSanitizer
{
    /** @return array{bytes: string, width: int, height: int} */
    public function clean(string $path, string $mime): array
    {
        $info = @getimagesize($path);
        if ($info === false || ! in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true) || $info['mime'] !== $mime) {
            throw $this->refuse('That file is not a readable JPEG, PNG or WebP photo.');
        }
        if ($info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > (int) config('mai-gida.media.listing_photo.max_pixels')) {
            throw $this->refuse('That photo is too large in pixels. Resize it to 1600 px on the long edge and try again.');
        }

        return match ($this->driver()) {
            'imagick' => $this->imagick($path, $mime),
            'gd' => $this->gd($path, $mime),
            default => $this->asSent($path, $info),
        };
    }

    private function driver(): string
    {
        $want = (string) config('mai-gida.media.listing_photo.image_driver', 'auto');
        $has = ['imagick' => class_exists(\Imagick::class), 'gd' => function_exists('imagecreatefromstring')];

        return match (true) {
            $want === 'none' => 'none',
            $want === 'imagick' && $has['imagick'], $want === 'auto' && $has['imagick'] => 'imagick',
            $want === 'gd' && $has['gd'], in_array($want, ['auto', 'imagick'], true) && $has['gd'] => 'gd',
            default => 'none',
        };
    }

    /** @return array{bytes: string, width: int, height: int} */
    private function imagick(string $path, string $mime): array
    {
        try {
            $image = new \Imagick($path);
            if (method_exists($image, 'autoOrient')) {
                $image->autoOrient();
            }
            $image->stripImage();
            $image->setImageFormat(['image/jpeg' => 'jpeg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime]);
            if ($mime === 'image/jpeg') {
                $image->setImageCompressionQuality(85);
            }

            return ['bytes' => $image->getImageBlob(), 'width' => $image->getImageWidth(), 'height' => $image->getImageHeight()];
        } catch (\ImagickException) {
            throw $this->refuse('That file is not a readable JPEG, PNG or WebP photo.');
        }
    }

    /** @return array{bytes: string, width: int, height: int} */
    private function gd(string $path, string $mime): array
    {
        $image = @imagecreatefromstring((string) file_get_contents($path));
        if ($image === false) {
            throw $this->refuse('That file is not a readable JPEG, PNG or WebP photo.');
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);
        ob_start();
        match ($mime) {
            'image/jpeg' => imagejpeg($image, null, 85),
            'image/png' => imagepng($image),
            default => imagewebp($image, null, 85),
        };
        $bytes = (string) ob_get_clean();
        $size = [imagesx($image), imagesy($image)];
        imagedestroy($image);

        return ['bytes' => $bytes, 'width' => $size[0], 'height' => $size[1]];
    }

    /**
     * @param  array<int|string, mixed>  $info
     * @return array{bytes: string, width: int, height: int}
     */
    private function asSent(string $path, array $info): array
    {
        $bytes = (string) file_get_contents($path);
        if (str_contains(substr($bytes, 0, 131_072), "Exif\0\0") || str_contains($bytes, 'eXIf')) {
            throw $this->refuse('This photo carries location data (EXIF) and this server cannot remove it. Save a copy without location data and try again.');
        }

        return ['bytes' => $bytes, 'width' => (int) $info[0], 'height' => (int) $info[1]];
    }

    private function refuse(string $message): ValidationException
    {
        return ValidationException::withMessages(['file' => $message]);
    }
}
