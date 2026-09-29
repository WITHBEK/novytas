<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->input('stock') === 'in') {
            $this->merge(['availability' => 'in_stock']);
        }
    }

    protected function getRedirectUrl(): string
    {
        return route('products.index');
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9-]+$/'],
            'brand' => ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9-]+$/'],
            'availability' => ['nullable', Rule::in(['in_stock', 'out_of_stock'])],
            'stock' => ['nullable', Rule::in(['in'])],
            'min_price' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:999999999999', ...($this->filled('min_price') ? ['gte:min_price'] : [])],
            'sort' => ['nullable', Rule::in(['default', 'newest', 'price_asc', 'price_desc', 'name_asc', 'name'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.max' => 'Хайх үг 100 тэмдэгтээс хэтрэхгүй байна.',
            '*.integer' => 'Бүхэл тоо оруулна уу.',
            '*.min' => 'Зөв утга оруулна уу.',
            '*.in' => 'Сонголтоо дахин шалгана уу.',
            '*.regex' => 'Шүүлтүүрийн утга буруу байна.',
            'max_price.gte' => 'Дээд үнэ доод үнээс бага байж болохгүй.',
        ];
    }
}
