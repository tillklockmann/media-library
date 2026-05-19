<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Folder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FolderCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_a_child_of_the_root_folder(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();

        $response = $this->post('/folders', [
            'parent_id' => $root->id,
            'name' => 'Holiday 2025',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('folders', [
            'parent_id' => $root->id,
            'name' => 'Holiday 2025',
        ]);
    }

    public function test_user_can_create_a_subfolder(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        $parent = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'Holiday 2025']);

        $response = $this->post('/folders', [
            'parent_id' => $parent->id,
            'name' => 'Iceland',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('folders', [
            'parent_id' => $parent->id,
            'name' => 'Iceland',
        ]);
    }

    public function test_duplicate_sibling_name_is_rejected(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        Folder::factory()->create(['parent_id' => $root->id, 'name' => 'Holiday 2025']);

        $response = $this->post('/folders', [
            'parent_id' => $root->id,
            'name' => 'Holiday 2025',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertSame(1, Folder::query()->where('name', 'Holiday 2025')->count());
    }

    public function test_same_name_under_different_parents_is_allowed(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        $parentA = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'A']);
        $parentB = Folder::factory()->create(['parent_id' => $root->id, 'name' => 'B']);

        $this->post('/folders', ['parent_id' => $parentA->id, 'name' => 'Iceland'])
            ->assertRedirect();
        $this->post('/folders', ['parent_id' => $parentB->id, 'name' => 'Iceland'])
            ->assertRedirect();

        $this->assertSame(2, Folder::query()->where('name', 'Iceland')->count());
    }
}
