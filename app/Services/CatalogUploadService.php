<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class CatalogUploadService
{
    public static function rules(): array
    {
        return ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=6000,max_height=6000'];
    }

    public function store(UploadedFile $file, string $folder): string
    {
        if (! in_array($folder, ['categories', 'brands'], true)) {
            throw new \InvalidArgumentException('Invalid image folder.');
        }
        Validator::make(['image' => $file], ['image' => ['required', ...self::rules()]])->validate();
        $path = $file->store($folder, 'public');
        if ($path === false) {
            throw new RuntimeException('Зураг хадгалж чадсангүй.');
        }

        return 'storage/'.$path;
    }

    public function delete(?string $path): void
    {
        if ($path && preg_match('~^storage/(?:categories|brands)/[a-zA-Z0-9]+\.(?:jpg|jpeg|png|webp)$~', $path)) {
            if (! Storage::disk('public')->delete(substr($path, 8))) {
                throw new RuntimeException('Зураг устгаж чадсангүй.');
            }
        }
    }
}
