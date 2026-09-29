<?php

namespace App\Http\Requests;

use App\Services\PhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->phone) && strlen($this->phone) <= 40 && trim($this->phone) !== '') {
            $this->merge(['phone' => app(PhoneNormalizer::class)->normalize($this->phone)]);
        }
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^\+976[0-9]{8}$/D'],
            'delivery_address' => ['required', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:2000'],
            'checkout_token' => ['required', 'uuid'],
            'paid' => ['prohibited'], 'payment_status' => ['prohibited'], 'order_status' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return ['customer_name.required' => 'Овог нэрээ оруулна уу.', 'phone.required' => 'Утасны дугаараа оруулна уу.',
            'delivery_address.required' => 'Хүргэлтийн хаягаа оруулна уу.', '*.max' => 'Оруулсан мэдээлэл хэт урт байна.',
            'checkout_token.*' => 'Хуудсаа шинэчлээд дахин оролдоно уу.'];
    }

    protected function getRedirectUrl(): string
    {
        return route('checkout.index');
    }
}
