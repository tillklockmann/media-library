<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Thumbnails\InterventionThumbnailGenerator;
use App\Services\Thumbnails\ThumbnailGenerator;
use Illuminate\Support\ServiceProvider;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ImageManager::class, fn () => new ImageManager(new GdDriver));
        $this->app->bind(ThumbnailGenerator::class, InterventionThumbnailGenerator::class);
    }

    public function boot(): void {}
}
