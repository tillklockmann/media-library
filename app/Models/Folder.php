<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Staudenmeir\LaravelAdjacencyList\Eloquent\HasRecursiveRelationships;

/**
 * @property int $id
 * @property ?int $parent_id
 * @property string $name
 * @property bool $is_root
 */
class Folder extends Model
{
    use HasFactory;
    use HasRecursiveRelationships;

    protected $fillable = [
        'parent_id',
        'name',
        'is_root',
    ];

    protected $casts = [
        'is_root' => 'bool',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(Image::class);
    }

    public function getParentKeyName(): string
    {
        return 'parent_id';
    }
}
