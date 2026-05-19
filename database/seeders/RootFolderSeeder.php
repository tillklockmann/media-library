<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Folder;
use Illuminate\Database\Seeder;

class RootFolderSeeder extends Seeder
{
    public function run(): void
    {
        Folder::query()->firstOrCreate(
            ['parent_id' => null],
            ['name' => '/', 'is_root' => true],
        );
    }
}
