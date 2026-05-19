<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ThumbnailStatus;
use App\Jobs\GenerateThumbnail;
use App\Models\Folder;
use App\Models\Image;
use Illuminate\Http\UploadedFile;

class ImageService
{
    /**
     * @param  array<int, UploadedFile>  $files
     * @return array<int, Image>
     */
    public function upload(Folder $folder, array $files): array
    {
        $stored = [];

        foreach ($files as $file) {
            $stored[] = $this->storeOne($folder, $file);
        }

        return $stored;
    }

    private function storeOne(Folder $folder, UploadedFile $file): Image
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');

        $image = Image::query()->create([
            'folder_id' => $folder->id,
            'original_filename' => $file->getClientOriginalName(),
            'stored_filename' => 'placeholder',
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'byte_size' => $file->getSize() ?: 0,
            'thumbnail_status' => ThumbnailStatus::Pending->value,
            'uploaded_at' => now(),
        ]);

        $storedName = "{$image->id}.{$extension}";
        $file->storeAs('originals', $storedName, 'public');

        $image->stored_filename = $storedName;
        $image->save();

        GenerateThumbnail::dispatch($image->id);

        return $image;
    }
}
