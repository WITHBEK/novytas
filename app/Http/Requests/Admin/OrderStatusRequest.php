<?php

namespace App\Http\Requests\Admin;

use App\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->is_active;
    }

    public function rules(): array
    {
        return [
            'order_status' => ['required', Rule::enum(OrderStatus::class)],
            'expected_status' => ['required', Rule::enum(OrderStatus::class)],
            'payment_status' => ['prohibited'], 'paid_at' => ['prohibited'],
            'total' => ['prohibited'], 'payments' => ['prohibited'],
        ];
    }
}
