<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ThumbnailStatus;
use App\Models\Folder;
use App\Models\Image;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Image>
 */
class ImageFactory extends Factory
{
    protected $model = Image::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'folder_id' => Folder::factory(),
            'original_filename' => $this->faker->word().'.jpg',
            'stored_filename' => $this->faker->uuid().'.jpg',
            'mime_type' => 'image/jpeg',
            'byte_size' => 1024,
            'width' => 800,
            'height' => 600,
            'thumbnail_status' => ThumbnailStatus::Pending->value,
            'thumbnail_stored_at' => null,
            'uploaded_at' => now(),
        ];
    }
}
