<?php

declare(strict_types=1);

namespace App\Services\Thumbnails;

interface ThumbnailGenerator
{
    /**
     * Generate a thumbnail of `$sourcePath` at `$destinationPath`, with the
     * longest edge no larger than `$maxEdgePx`, preserving aspect ratio.
     *
     * @throws ThumbnailGenerationException when the source cannot be decoded
     *                                      or the destination cannot be written.
     */
    public function generate(string $sourcePath, string $destinationPath, int $maxEdgePx): void;
}
