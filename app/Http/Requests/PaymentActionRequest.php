<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array_fill_keys(['paid', 'status', 'payment_status', 'amount', 'price', 'total', 'total_amount', 'payment_id', 'invoice_id', 'provider_response'], ['prohibited']);
    }
}
