<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\EncoderInterface;
use Throwable;

/**
 * Allège les images servies aux téléphones : l'original est ramené à
 * 1600 px au plus, et une miniature WebP de 600 px sert dans les listes.
 * Un échec ne bloque jamais l'envoi : l'image reste alors telle quelle.
 */
class MediaOptimizer
{
    public const MAX_SIDE = 1600;

    public const THUMB_SIDE = 600;

    /** Au-delà, l'original est réencodé même s'il est déjà assez petit. */
    private const HEAVY_BYTES = 400 * 1024;

    public function optimize(Media $media): bool
    {
        $disk = Storage::disk(config('media.disk'));

        try {
            $image = ImageManager::usingDriver(GdDriver::class)->decode((string) $disk->get($media->path));
            $changes = [];

            if ($image->width() > self::MAX_SIDE || $image->height() > self::MAX_SIDE || $media->file_size > self::HEAVY_BYTES) {
                $image->scaleDown(self::MAX_SIDE, self::MAX_SIDE);
                $encoded = (string) $image->encode($this->encoderFor($media->mime_type));

                if (strlen($encoded) < ($disk->size($media->path) ?: PHP_INT_MAX)) {
                    $disk->put($media->path, $encoded);
                    $changes = ['file_size' => strlen($encoded), 'width' => $image->width(), 'height' => $image->height()];
                }
            }

            $thumb = self::thumbPath($media->path);
            $disk->put($thumb, (string) $image->scaleDown(self::THUMB_SIDE, self::THUMB_SIDE)->encode(new WebpEncoder(75)));
            $media->update($changes + ['thumb_path' => $thumb]);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    public static function thumbPath(string $path): string
    {
        $directory = pathinfo($path, PATHINFO_DIRNAME);

        return ($directory === '.' ? '' : $directory.'/').'thumbs/'.pathinfo($path, PATHINFO_FILENAME).'.webp';
    }

    private function encoderFor(?string $mimeType): EncoderInterface
    {
        return match ($mimeType) {
            'image/png' => new PngEncoder,
            'image/webp' => new WebpEncoder(80),
            default => new JpegEncoder(82, progressive: true),
        };
    }
}
