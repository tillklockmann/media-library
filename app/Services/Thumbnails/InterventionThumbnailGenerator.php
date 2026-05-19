<?php

declare(strict_types=1);

namespace App\Services\Thumbnails;

use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;
use Throwable;

class InterventionThumbnailGenerator implements ThumbnailGenerator
{
    public function __construct(private readonly ImageManager $manager) {}

    public function generate(string $sourcePath, string $destinationPath, int $maxEdgePx): void
    {
        try {
            $image = $this->manager->decodePath($sourcePath);
        } catch (Throwable $e) {
            throw new ThumbnailGenerationException(
                "Failed to decode source image at {$sourcePath}: {$e->getMessage()}",
                previous: $e,
            );
        }

        $image->scaleDown(width: $maxEdgePx, height: $maxEdgePx);

        try {
            $encoded = $image->encode(new JpegEncoder(quality: 82));
            $written = file_put_contents($destinationPath, (string) $encoded);
            if ($written === false) {
                throw new ThumbnailGenerationException(
                    "Failed to write thumbnail to {$destinationPath}.",
                );
            }
        } catch (ThumbnailGenerationException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ThumbnailGenerationException(
                "Failed to encode/write thumbnail: {$e->getMessage()}",
                previous: $e,
            );
        }
    }
}
