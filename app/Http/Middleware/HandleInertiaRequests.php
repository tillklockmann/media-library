<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Folder;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'folder_tree' => fn () => $this->folderTree(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function folderTree(): array
    {
        return Folder::query()
            ->orderBy('parent_id')
            ->orderBy('name')
            ->get()
            ->map(fn (Folder $folder): array => [
                'id' => $folder->id,
                'name' => $folder->name,
                'parent_id' => $folder->parent_id,
                'is_root' => $folder->is_root,
            ])
            ->all();
    }
}
