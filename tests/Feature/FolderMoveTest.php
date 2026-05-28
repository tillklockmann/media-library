<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\Image;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FolderMoveTest extends TestCase
{
    use RefreshDatabase;

    public function test_rename_folder_keeps_contents(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        $folder = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'Old']);
        $image = Image::factory()->create(['folder_id' => $folder->id]);

        $response = $this->patch("/folders/{$folder->id}", ['name' => 'New']);

        $response->assertRedirect();
        $this->assertDatabaseHas('folders', ['id' => $folder->id, 'name' => 'New']);
        $this->assertDatabaseHas('images', ['id' => $image->id, 'folder_id' => $folder->id]);
    }

    public function test_move_folder_with_subfolder_and_image(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        $a = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'A']);
        $b = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'B']);
        $child = Folder::factory()->create(['parent_id' => $a->id, 'name' => 'child']);
        $image = Image::factory()->create(['folder_id' => $a->id]);

        $response = $this->patch("/folders/{$a->id}", ['parent_id' => $b->id]);

        $response->assertRedirect();
        $this->assertDatabaseHas('folders', ['id' => $a->id, 'parent_id' => $b->id]);
        $this->assertDatabaseHas('folders', ['id' => $child->id, 'parent_id' => $a->id]);
        $this->assertDatabaseHas('images', ['id' => $image->id, 'folder_id' => $a->id]);
    }

    public function test_move_into_own_descendant_is_rejected(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        $a = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'A']);
        $child = Folder::factory()->create(['parent_id' => $a->id, 'name' => 'child']);

        $response = $this->patch("/folders/{$a->id}", ['parent_id' => $child->id]);

        $response->assertSessionHasErrors('parent_id');
        $this->assertDatabaseHas('folders', ['id' => $a->id, 'parent_id' => $root->id]);
    }

    public function test_move_into_self_is_rejected(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        $a = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'A']);

        $response = $this->patch("/folders/{$a->id}", ['parent_id' => $a->id]);

        $response->assertSessionHasErrors('parent_id');
    }

    public function test_move_rejects_sibling_name_collision(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        $a = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'A']);
        $b = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'B']);
        Folder::factory()->create(['parent_id' => $b->id, 'name' => 'A']);

        $response = $this->patch("/folders/{$a->id}", ['parent_id' => $b->id]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseHas('folders', ['id' => $a->id, 'parent_id' => $root->id]);
    }

    public function test_root_folder_cannot_be_renamed_or_moved(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        $other = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'X']);

        $response = $this->patch("/folders/{$root->id}", ['name' => 'new-root']);
        $response->assertStatus(403);

        $response = $this->patch("/folders/{$root->id}", ['parent_id' => $other->id]);
        $response->assertStatus(403);

        $this->assertDatabaseHas('folders', ['id' => $root->id, 'parent_id' => null, 'is_root' => true]);
    }
}
