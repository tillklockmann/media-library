<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Folder;

class FolderService
{
    public function create(Folder $parent, string $name): Folder
    {
        $conflict = Folder::query()
            ->where('parent_id', $parent->id)
            ->where('name', $name)
            ->exists();

        if ($conflict) {
            throw new FolderNameTakenException(
                "A folder named '{$name}' already exists under this parent.",
            );
        }

        return Folder::query()->create([
            'parent_id' => $parent->id,
            'name' => $name,
            'is_root' => false,
        ]);
    }
}
