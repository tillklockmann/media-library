<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\Image;
use App\Models\ImageList;
use App\Models\ImageListItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FolderDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_folder_can_be_deleted_without_confirmation(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        $folder = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'Empty']);

        $response = $this->delete("/folders/{$folder->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('folders', ['id' => $folder->id]);
    }

    public function test_non_empty_folder_requires_confirmation(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        $folder = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'Holiday']);
        Image::factory()->create(['folder_id' => $folder->id]);

        $response = $this->delete("/folders/{$folder->id}");

        $response->assertSessionHasErrors('confirm');
        $this->assertDatabaseHas('folders', ['id' => $folder->id]);
    }

    public function test_non_empty_folder_deletes_with_confirmation_cascades_to_descendants(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        $folder = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'Holiday']);
        $child = Folder::factory()->create(['parent_id' => $folder->id, 'name' => 'Iceland']);
        $image = Image::factory()->create(['folder_id' => $child->id]);

        $list = ImageList::query()->create(['name' => 'Best of']);
        ImageListItem::query()->create([
            'image_list_id' => $list->id,
            'image_id' => $image->id,
            'position' => 1,
        ]);

        $response = $this->delete("/folders/{$folder->id}", ['confirm' => true]);

        $response->assertRedirect();
        $this->assertDatabaseMissing('folders', ['id' => $folder->id]);
        $this->assertDatabaseMissing('folders', ['id' => $child->id]);
        $this->assertDatabaseMissing('images', ['id' => $image->id]);
        $this->assertDatabaseMissing('image_list_items', ['image_id' => $image->id]);
        $this->assertDatabaseHas('image_lists', ['id' => $list->id]);
    }

    public function test_root_folder_cannot_be_deleted(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();

        $response = $this->delete("/folders/{$root->id}", ['confirm' => true]);

        $response->assertStatus(403);
        $this->assertDatabaseHas('folders', ['id' => $root->id, 'is_root' => true]);
    }
}
