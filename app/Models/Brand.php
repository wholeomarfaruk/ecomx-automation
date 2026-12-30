<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'description', 'status', 'featured',
        'logo_image_id', 'cover_image_id',
        'meta_image_id', 'meta_title', 'meta_description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
        ];
    }

    public function logoImage(): BelongsTo
    {
        return $this->belongsTo(File::class, 'logo_image_id');
    }

    public function coverImage(): BelongsTo
    {
        return $this->belongsTo(File::class, 'cover_image_id');
    }

    public function metaImage(): BelongsTo
    {
        return $this->belongsTo(File::class, 'meta_image_id');
    }

    /** Logo URL, else the cover's; null when neither has a file. Eager load logoImage.items and coverImage.items on lists. */
    public function logoUrl(): ?string
    {
        foreach ([$this->logoImage, $this->coverImage] as $file) {
            if ($path = $file?->items->firstWhere('type', 'original')?->path) {
                return asset('storage/' . $path);
            }
        }

        return null;
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'brand_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active')->orderBy('sort_order')->orderBy('name');
    }
}
