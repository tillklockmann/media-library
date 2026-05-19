<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreFolderRequest;
use App\Models\Folder;
use App\Services\FolderService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class FolderController
{
    public function root(): RedirectResponse
    {
        $root = Folder::query()->where('is_root', true)->firstOrFail();

        return redirect()->route('folders.show', $root);
    }

    public function show(Folder $folder): Response
    {
        $folder->loadMissing('children');
        $images = $folder->images()
            ->orderByDesc('uploaded_at')
            ->get()
            ->map(fn ($image) => [
                'id' => $image->id,
                'original_filename' => $image->original_filename,
                'width' => $image->width,
                'height' => $image->height,
                'thumbnail_status' => $image->thumbnail_status->value,
                'thumbnail_url' => $image->thumbnail_status->value === 'ready'
                    ? asset("storage/thumbnails/{$image->id}.jpg")
                    : null,
                'original_url' => asset("storage/originals/{$image->stored_filename}"),
            ])
            ->all();

        $breadcrumbs = $folder->ancestorsAndSelf()
            ->get()
            ->sortBy('depth')
            ->reverse()
            ->values()
            ->map(fn ($f) => ['id' => $f->id, 'name' => $f->is_root ? '/' : $f->name])
            ->all();

        return Inertia::render('Folders/Show', [
            'folder' => [
                'id' => $folder->id,
                'name' => $folder->is_root ? '/' : $folder->name,
                'is_root' => $folder->is_root,
                'parent_id' => $folder->parent_id,
                'breadcrumbs' => $breadcrumbs,
            ],
            'subfolders' => $folder->children
                ->map(fn (Folder $child) => [
                    'id' => $child->id,
                    'name' => $child->name,
                    'image_count' => $child->images()->count(),
                ])
                ->values()
                ->all(),
            'images' => $images,
        ]);
    }

    public function store(StoreFolderRequest $request, FolderService $service): RedirectResponse
    {
        $parent = Folder::query()->findOrFail($request->integer('parent_id'));
        $created = $service->create($parent, (string) $request->string('name'));

        return redirect()->route('folders.show', $created)->with('success', "Created folder '{$created->name}'.");
    }
}
