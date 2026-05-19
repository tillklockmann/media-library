<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 */
class ImageList extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(ImageListItem::class);
    }

    public function images(): BelongsToMany
    {
        return $this->belongsToMany(Image::class, 'image_list_items')
            ->withPivot('position')
            ->withTimestamps()
            ->orderBy('image_list_items.position');
    }
}
