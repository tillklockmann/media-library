<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ThumbnailStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $folder_id
 * @property string $original_filename
 * @property string $stored_filename
 * @property string $mime_type
 * @property int $byte_size
 * @property ?int $width
 * @property ?int $height
 * @property ThumbnailStatus $thumbnail_status
 * @property ?Carbon $thumbnail_stored_at
 * @property Carbon $uploaded_at
 */
class Image extends Model
{
    use HasFactory;

    protected $fillable = [
        'folder_id',
        'original_filename',
        'stored_filename',
        'mime_type',
        'byte_size',
        'width',
        'height',
        'thumbnail_status',
        'thumbnail_stored_at',
        'uploaded_at',
    ];

    protected $casts = [
        'byte_size' => 'int',
        'width' => 'int',
        'height' => 'int',
        'thumbnail_status' => ThumbnailStatus::class,
        'thumbnail_stored_at' => 'datetime',
        'uploaded_at' => 'datetime',
    ];

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function lists(): BelongsToMany
    {
        return $this->belongsToMany(ImageList::class, 'image_list_items')
            ->withPivot('position')
            ->withTimestamps();
    }
}
