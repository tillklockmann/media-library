<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ThumbnailStatus;
use App\Jobs\GenerateThumbnail;
use App\Models\Folder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Bus::fake();
    }

    public function test_user_can_upload_a_jpeg_into_a_folder(): void
    {
        $folder = Folder::factory()->create([
            'parent_id' => Folder::query()->where('is_root', true)->value('id'),
        ]);

        $response = $this->post("/folders/{$folder->id}/images", [
            'images' => [UploadedFile::fake()->image('photo.jpg', 1200, 800)],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('images', 1);
        $image = $folder->images()->firstOrFail();
        Storage::disk('public')->assertExists("originals/{$image->stored_filename}");
        $this->assertSame(ThumbnailStatus::Pending, $image->thumbnail_status);
        Bus::assertDispatched(GenerateThumbnail::class);
    }

    public function test_invalid_format_is_rejected(): void
    {
        $folder = Folder::factory()->create();

        $response = $this->post("/folders/{$folder->id}/images", [
            'images' => [UploadedFile::fake()->create('document.txt', 10, 'text/plain')],
        ]);

        $response->assertSessionHasErrors('images.0');
        $this->assertDatabaseCount('images', 0);
    }

    public function test_oversize_upload_is_rejected(): void
    {
        $folder = Folder::factory()->create();

        $response = $this->post("/folders/{$folder->id}/images", [
            // 30 MB; FR-009 limit is 25 MB.
            'images' => [UploadedFile::fake()->create('huge.jpg', 30 * 1024, 'image/jpeg')],
        ]);

        $response->assertSessionHasErrors('images.0');
        $this->assertDatabaseCount('images', 0);
    }

    public function test_duplicate_filename_is_stored_alongside_the_first(): void
    {
        $folder = Folder::factory()->create();

        $this->post("/folders/{$folder->id}/images", [
            'images' => [UploadedFile::fake()->image('vacation.jpg')],
        ])->assertRedirect();

        $this->post("/folders/{$folder->id}/images", [
            'images' => [UploadedFile::fake()->image('vacation.jpg')],
        ])->assertRedirect();

        $this->assertSame(2, $folder->images()->count());
        $images = $folder->images()->get();
        $this->assertNotSame($images[0]->stored_filename, $images[1]->stored_filename);
    }
}
