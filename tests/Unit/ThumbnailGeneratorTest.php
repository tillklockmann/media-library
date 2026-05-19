<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Thumbnails\InterventionThumbnailGenerator;
use App\Services\Thumbnails\ThumbnailGenerationException;
use Tests\TestCase;

class ThumbnailGeneratorTest extends TestCase
{
    public function test_generates_a_thumbnail_within_the_max_edge(): void
    {
        $sourcePath = $this->writeSampleJpeg(1200, 800);
        $destinationPath = tempnam(sys_get_temp_dir(), 'thumb_').'.jpg';

        try {
            $generator = app(InterventionThumbnailGenerator::class);
            $generator->generate($sourcePath, $destinationPath, 400);

            $this->assertFileExists($destinationPath);
            [$width, $height] = getimagesize($destinationPath) ?: [0, 0];
            $this->assertLessThanOrEqual(400, max($width, $height));
            $this->assertGreaterThan(0, min($width, $height));
        } finally {
            @unlink($sourcePath);
            @unlink($destinationPath);
        }
    }

    public function test_corrupt_source_raises_a_specific_exception(): void
    {
        $bogus = tempnam(sys_get_temp_dir(), 'bogus_');
        file_put_contents($bogus, 'this is not an image');

        try {
            $this->expectException(ThumbnailGenerationException::class);
            app(InterventionThumbnailGenerator::class)
                ->generate($bogus, tempnam(sys_get_temp_dir(), 'out_'), 400);
        } finally {
            @unlink($bogus);
        }
    }

    private function writeSampleJpeg(int $width, int $height): string
    {
        $im = imagecreatetruecolor($width, $height);
        imagefilledrectangle($im, 0, 0, $width, $height, imagecolorallocate($im, 200, 100, 50));
        $path = tempnam(sys_get_temp_dir(), 'src_').'.jpg';
        imagejpeg($im, $path, 80);
        imagedestroy($im);

        return $path;
    }
}
