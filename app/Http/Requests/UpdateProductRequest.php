<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateProductRequest extends StoreProductRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        foreach (['category_id', 'name_mn', 'price', 'stock_quantity'] as $field) {
            array_unshift($rules[$field], 'sometimes');
        }

        return $rules;
    }
}
