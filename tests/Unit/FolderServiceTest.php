<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Folder;
use App\Services\FolderNameTakenException;
use App\Services\FolderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FolderServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_child_under_the_given_parent(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        $service = app(FolderService::class);

        $created = $service->create($root, 'Holiday 2025');

        $this->assertSame('Holiday 2025', $created->name);
        $this->assertSame($root->id, $created->parent_id);
        $this->assertFalse($created->is_root);
    }

    public function test_rejects_duplicate_sibling_name(): void
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();
        $service = app(FolderService::class);
        $service->create($root, 'Holiday 2025');

        $this->expectException(FolderNameTakenException::class);
        $service->create($root, 'Holiday 2025');
    }
}
