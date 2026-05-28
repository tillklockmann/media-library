<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreFolderRequest;
use App\Http\Requests\UpdateFolderRequest;
use App\Models\Folder;
use App\Services\FolderDeletionRequiresConfirmationException;
use App\Services\FolderNameTakenException;
use App\Services\FolderService;
use App\Services\InvalidFolderMoveException;
use App\Services\RootFolderImmutableException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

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

    public function update(UpdateFolderRequest $request, Folder $folder, FolderService $service): RedirectResponse
    {
        if ($folder->is_root) {
            throw new HttpException(403, 'The root folder cannot be renamed or moved.');
        }

        try {
            if ($request->has('parent_id')) {
                $newParent = Folder::query()->findOrFail($request->integer('parent_id'));
                $service->move($folder, $newParent);
            }

            if ($request->has('name')) {
                $service->rename($folder, (string) $request->string('name'));
            }
        } catch (FolderNameTakenException $e) {
            throw ValidationException::withMessages(['name' => $e->getMessage()]);
        } catch (InvalidFolderMoveException $e) {
            throw ValidationException::withMessages(['parent_id' => $e->getMessage()]);
        } catch (RootFolderImmutableException $e) {
            throw new HttpException(403, $e->getMessage());
        }

        return redirect()
            ->route('folders.show', $folder)
            ->with('success', "Folder '{$folder->name}' updated.");
    }

    public function destroy(Request $request, Folder $folder, FolderService $service): RedirectResponse
    {
        if ($folder->is_root) {
            throw new HttpException(403, 'The root folder cannot be deleted.');
        }

        $confirm = $request->boolean('confirm');
        $parentId = $folder->parent_id;

        try {
            $service->delete($folder, $confirm);
        } catch (FolderDeletionRequiresConfirmationException $e) {
            throw ValidationException::withMessages(['confirm' => $e->getMessage()]);
        } catch (RootFolderImmutableException $e) {
            throw new HttpException(403, $e->getMessage());
        }

        $parent = $parentId
            ? Folder::query()->find($parentId)
            : Folder::query()->where('is_root', true)->first();

        return redirect()
            ->route('folders.show', $parent)
            ->with('success', 'Folder deleted.');
    }
}
