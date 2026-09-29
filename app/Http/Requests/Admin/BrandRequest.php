<?php

namespace App\Http\Requests\Admin;

use App\Services\CatalogUploadService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->is_active;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('brands')->ignore($this->route('brand'))],
            'country' => ['nullable', 'string', 'max:255'], 'website' => ['nullable', 'url:http,https', 'max:2048'],
            'description_mn' => ['nullable', 'string', 'max:10000'], 'description_en' => ['nullable', 'string', 'max:10000'],
            'image' => ['nullable', ...CatalogUploadService::rules()], 'remove_image' => ['sometimes', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:4294967295'], 'is_active' => ['required', 'boolean'],
        ];
    }
}
