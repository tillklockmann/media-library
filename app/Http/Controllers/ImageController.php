<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UploadImagesRequest;
use App\Models\Folder;
use App\Models\Image;
use App\Services\ImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

class ImageController
{
    public function store(
        Folder $folder,
        UploadImagesRequest $request,
        ImageService $service,
    ): RedirectResponse {
        /** @var array<int, UploadedFile> $files */
        $files = $request->file('images', []);
        $stored = $service->upload($folder, $files);
        $count = count($stored);

        return redirect()
            ->route('folders.show', $folder)
            ->with('success', "Uploaded {$count} image".($count === 1 ? '' : 's').'.');
    }

    public function status(Image $image): JsonResponse
    {
        return response()->json([
            'id' => $image->id,
            'thumbnail_status' => $image->thumbnail_status->value,
            'thumbnail_url' => $image->thumbnail_status->value === 'ready'
                ? asset("storage/thumbnails/{$image->id}.jpg")
                : null,
        ]);
    }
}
