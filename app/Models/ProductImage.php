<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'sort_order' => 'integer'];
    }

    public function getAltTextAttribute(): ?string
    {
        return $this->alt_mn ?: ($this->alt_en ?: $this->alt);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getUrlAttribute(): string
    {
        $path = $this->path;
        if (str_contains($path, '..') || ! preg_match('~\A(?:products|images|storage)/[a-zA-Z0-9/_ .-]+\z~', $path)) {
            return asset('images/product-placeholder.svg');
        }

        if (str_starts_with($path, 'images/')) {
            return is_file(public_path($path)) ? asset($path) : asset('images/product-placeholder.svg');
        }
        $path = preg_replace('~^storage/~', '', $path);

        return Storage::disk('public')->exists($path)
            ? Storage::disk('public')->url($path)
            : asset('images/product-placeholder.svg');
    }
}
