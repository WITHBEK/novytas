<?php

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use HasAutoSlug, HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_featured' => 'boolean', 'price' => 'integer', 'compare_price' => 'integer', 'stock_quantity' => 'integer', 'sort_order' => 'integer'];
    }

    protected function slugSources(): array
    {
        return ['name_mn', 'name_en'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereHas('category', fn ($category) => $category->active())
            ->where(fn ($brand) => $brand->whereNull('brand_id')->orWhereHas('brand', fn ($active) => $active->active()));
    }

    public function scopeForCards(Builder $query): Builder
    {
        return $query->with(['category', 'brand', 'primaryImage']);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    public function getNameAttribute(): string
    {
        return $this->name_mn ?: ($this->name_en ?: ($this->sku ?: 'Бүтээгдэхүүн'));
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->ofMany(['is_primary' => 'max', 'sort_order' => 'min', 'id' => 'min']);
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class)->orderBy('sort_order')->orderBy('id');
    }

    public function getDescriptionAttribute(): string
    {
        return $this->description_mn ?: ($this->description_en ?: '');
    }

    public function getShortDescriptionAttribute(): string
    {
        return $this->short_description_mn ?: ($this->short_description_en ?: '');
    }

    public function getImageUrlAttribute(): string
    {
        return $this->primaryImage?->url ?? asset('images/product-placeholder.svg');
    }

    public function getInStockAttribute(): bool
    {
        return $this->stock_quantity > 0;
    }

    /** In stock and priced: a product still at price 0 is shown but cannot be ordered. */
    public function getPurchasableAttribute(): bool
    {
        return $this->in_stock && $this->price > 0;
    }
}
