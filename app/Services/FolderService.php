<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Folder;
use Illuminate\Support\Facades\DB;

class FolderService
{
    public function create(Folder $parent, string $name): Folder
    {
        $this->assertSiblingNameAvailable($parent->id, $name);

        return Folder::query()->create([
            'parent_id' => $parent->id,
            'name' => $name,
            'is_root' => false,
        ]);
    }

    public function rename(Folder $folder, string $name): Folder
    {
        $this->assertNotRoot($folder);
        $this->assertSiblingNameAvailable($folder->parent_id, $name, $folder->id);

        $folder->name = $name;
        $folder->save();

        return $folder;
    }

    public function move(Folder $folder, Folder $newParent): Folder
    {
        $this->assertNotRoot($folder);

        if ($folder->id === $newParent->id) {
            throw new InvalidFolderMoveException('A folder cannot be moved into itself.');
        }

        $descendantIds = $folder->descendants()->pluck('id')->all();
        if (in_array($newParent->id, $descendantIds, true)) {
            throw new InvalidFolderMoveException('A folder cannot be moved into one of its own descendants.');
        }

        $this->assertSiblingNameAvailable($newParent->id, $folder->name, $folder->id);

        $folder->parent_id = $newParent->id;
        $folder->save();

        return $folder;
    }

    public function delete(Folder $folder, bool $confirm): void
    {
        $this->assertNotRoot($folder);

        $isEmpty = ! $folder->children()->exists() && ! $folder->images()->exists();

        if (! $isEmpty && ! $confirm) {
            throw new FolderDeletionRequiresConfirmationException(
                "Folder '{$folder->name}' is not empty; confirmation required.",
            );
        }

        DB::transaction(function () use ($folder): void {
            $folder->delete();
        });
    }

    private function assertNotRoot(Folder $folder): void
    {
        if ($folder->is_root) {
            throw new RootFolderImmutableException('The root folder cannot be renamed, moved, or deleted.');
        }
    }

    private function assertSiblingNameAvailable(?int $parentId, string $name, ?int $ignoreId = null): void
    {
        $query = Folder::query()
            ->where('parent_id', $parentId)
            ->where('name', $name);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw new FolderNameTakenException(
                "A folder named '{$name}' already exists under this parent.",
            );
        }
    }
}
