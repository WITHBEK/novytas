<?php

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    use HasAutoSlug, HasFactory;

    protected $guarded = ['id'];

    protected function slugSources(): array
    {
        return ['name'];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Active brands with at least one product on sale, so filters never lead to an empty list. */
    public function scopeWithPublishedProducts(Builder $query): Builder
    {
        return $query->active()->whereHas('products', fn (Builder $products) => $products->published());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
