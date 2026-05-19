<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $image_list_id
 * @property int $image_id
 * @property int $position
 */
class ImageListItem extends Model
{
    protected $fillable = [
        'image_list_id',
        'image_id',
        'position',
    ];

    protected $casts = [
        'position' => 'int',
    ];

    public function imageList(): BelongsTo
    {
        return $this->belongsTo(ImageList::class);
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Image::class);
    }
}
