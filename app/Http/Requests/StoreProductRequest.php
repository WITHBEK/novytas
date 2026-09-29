<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Services\CatalogUploadService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->is_active;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $product = $this->route('product');
        $id = $product instanceof Product ? $product->id : null;

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'sku' => ['nullable', 'string', 'max:255', Rule::unique('products', 'sku')->ignore($id)],
            'slug' => [$id ? 'sometimes' : 'nullable', $id ? 'required' : 'nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('products', 'slug')->ignore($id)],
            'name_mn' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'short_description_mn' => ['nullable', 'string', 'max:2000'],
            'short_description_en' => ['nullable', 'string', 'max:2000'],
            'description_mn' => ['nullable', 'string', 'max:50000'],
            'description_en' => ['nullable', 'string', 'max:50000'],
            'price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'compare_price' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'model' => ['nullable', 'string', 'max:255'],
            'manufacturer_country' => ['nullable', 'string', 'max:255'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:4294967295'],
            'seo_title_mn' => ['nullable', 'string', 'max:255'],
            'seo_title_en' => ['nullable', 'string', 'max:255'],
            'seo_description_mn' => ['nullable', 'string', 'max:1000'],
            'seo_description_en' => ['nullable', 'string', 'max:1000'],
            'images' => ['sometimes', 'array', 'max:10'],
            'images.*' => ['required', ...CatalogUploadService::rules()],
            'specifications' => ['sometimes', 'array', 'max:100'],
            'specifications_present' => ['sometimes', 'boolean'],
            'specifications.*' => ['array:label_mn,label_en,value_mn,value_en,sort_order'],
            'specifications.*.label_mn' => ['required', 'string', 'max:255'],
            'specifications.*.label_en' => ['nullable', 'string', 'max:255'],
            'specifications.*.value_mn' => ['required', 'string', 'max:10000'],
            'specifications.*.value_en' => ['nullable', 'string', 'max:10000'],
            'specifications.*.sort_order' => ['sometimes', 'integer', 'min:0', 'max:4294967295'],
        ];
    }
}
