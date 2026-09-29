<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => [$this->isMethod('post') ? 'required' : 'sometimes', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    public function messages(): array
    {
        return ['quantity.*' => 'Тоо ширхэг 1–99 хооронд бүхэл тоо байна.', 'product_id.*' => 'Бүтээгдэхүүнээ сонгоно уу.'];
    }
}
