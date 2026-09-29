<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class TaxonomyService
{
    public function __construct(private CatalogUploadService $uploads) {}

    public function save(Category|Brand $model, array $data): void
    {
        $column = $model instanceof Category ? 'image_path' : 'logo_path';
        $newPath = isset($data['image']) ? $this->uploads->store($data['image'], $model instanceof Category ? 'categories' : 'brands') : null;
        $oldPath = null;
        try {
            DB::transaction(function () use ($model, $data, $column, $newPath, &$oldPath) {
                if ($model instanceof Category) {
                    $parents = Category::orderBy('id')->lockForUpdate()->pluck('parent_id', 'id');
                    $parent = $data['parent_id'] ?? null;
                    $seen = [];
                    while ($parent) {
                        if ((int) $parent === $model->id || isset($seen[$parent])) {
                            throw ValidationException::withMessages(['parent_id' => 'Ангиллын холбоос давталт үүсгэж байна.']);
                        }
                        $seen[$parent] = true;
                        $parent = $parents[$parent] ?? null;
                    }
                }
                if ($model->exists) {
                    $model->setRawAttributes($model->newQuery()->whereKey($model->id)->lockForUpdate()->firstOrFail()->getAttributes(), true);
                }
                $oldPath = $model->{$column};
                $model->fill(Arr::except($data, ['image', 'remove_image']));
                if ($newPath || ($data['remove_image'] ?? false)) {
                    $model->{$column} = $newPath;
                }
                $model->save();
            }, 3);
        } catch (Throwable $exception) {
            $this->uploads->delete($newPath);
            throw $exception;
        }
        if ($newPath || ($data['remove_image'] ?? false)) {
            $this->uploads->delete($oldPath);
        }
    }

    public function delete(Category|Brand $model): void
    {
        $path = DB::transaction(function () use ($model) {
            $locked = $model->newQuery()->whereKey($model->id)->lockForUpdate()->firstOrFail();
            if ($locked->products()->exists() || ($locked instanceof Category && $locked->children()->exists())) {
                throw ValidationException::withMessages(['delete' => 'Холбоотой бүтээгдэхүүн эсвэл дэд ангилалтай тул устгах боломжгүй. Идэвхгүй болгоно уу.']);
            }
            $path = $locked instanceof Category ? $locked->image_path : $locked->logo_path;
            $locked->delete();

            return $path;
        }, 3);
        $this->uploads->delete($path);
    }
}
