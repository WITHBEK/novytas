<?php

namespace App\Http\Requests\Admin;

use App\Services\CatalogUploadService;
use Illuminate\Foundation\Http\FormRequest;

class ProductImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->is_active;
    }

    public function rules(): array
    {
        return $this->isMethod('post') ? [
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', ...CatalogUploadService::rules()],
        ] : [
            'alt_mn' => ['nullable', 'string', 'max:255'], 'alt_en' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:4294967295'], 'is_primary' => ['required', 'boolean'],
        ];
    }
}
