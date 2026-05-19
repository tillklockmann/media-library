<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ThumbnailStatus;
use App\Models\Image;
use App\Services\Thumbnails\ThumbnailGenerationException;
use App\Services\Thumbnails\ThumbnailGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerateThumbnail implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly int $imageId) {}

    public function handle(ThumbnailGenerator $generator): void
    {
        $image = Image::query()->findOrFail($this->imageId);

        $originalDiskPath = "originals/{$image->stored_filename}";
        $thumbnailDiskPath = "thumbnails/{$image->id}.jpg";

        $sourceAbs = Storage::disk('public')->path($originalDiskPath);
        $destAbs = Storage::disk('public')->path($thumbnailDiskPath);

        Storage::disk('public')->makeDirectory('thumbnails');

        try {
            $generator->generate($sourceAbs, $destAbs, maxEdgePx: 400);
        } catch (ThumbnailGenerationException $e) {
            $image->thumbnail_status = ThumbnailStatus::Failed;
            $image->save();
            throw $e;
        }

        [$width, $height] = getimagesize($sourceAbs) ?: [null, null];

        $image->fill([
            'thumbnail_status' => ThumbnailStatus::Ready,
            'thumbnail_stored_at' => now(),
            'width' => $width,
            'height' => $height,
        ])->save();
    }

    public function failed(?Throwable $e): void
    {
        $image = Image::query()->find($this->imageId);
        if ($image && $image->thumbnail_status !== ThumbnailStatus::Ready) {
            $image->thumbnail_status = ThumbnailStatus::Failed;
            $image->save();
        }
    }
}
