<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Fills a unique URL slug from the model's name whenever it is blank. Admins never
 * edit slugs, and an existing slug is kept on rename so shared links keep working.
 */
trait HasAutoSlug
{
    /** @return list<string> columns tried in order to build the slug */
    abstract protected function slugSources(): array;

    protected static function bootHasAutoSlug(): void
    {
        static::saving(function (self $model) {
            if (filled($model->slug)) {
                return;
            }
            $name = collect($model->slugSources())->map(fn ($column) => $model->{$column})->first(fn ($value) => filled($value));
            $base = substr(Str::slug((string) $name) ?: Str::lower(class_basename($model)), 0, 140);
            $slug = $base;
            for ($suffix = 2; $model->newQuery()->where('slug', $slug)->whereKeyNot($model->getKey())->exists(); $suffix++) {
                $slug = $base.'-'.$suffix;
            }
            $model->slug = $slug;
        });
    }
}
