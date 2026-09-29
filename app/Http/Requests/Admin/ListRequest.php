<?php

namespace App\Http\Requests\Admin;

use App\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->is_active;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'category' => ['nullable', 'integer', 'exists:categories,id'], 'brand' => ['nullable', 'integer', 'exists:brands,id'],
            'active' => ['nullable', Rule::in(['0', '1'])], 'featured' => ['nullable', Rule::in(['0', '1'])],
            'stock' => ['nullable', Rule::in(['in', 'out'])],
            'order_status' => ['nullable', Rule::enum(OrderStatus::class)],
            'payment_status' => ['nullable', Rule::in(['pending', 'paid', 'failed', 'cancelled', 'expired', 'refunded'])],
            'attention' => ['nullable', Rule::in(['1'])],
            'method' => ['nullable', Rule::in(['phone', 'google'])],
            'status' => ['nullable', Rule::in(['creating', 'pending', 'paid', 'failed', 'cancelled', 'expired', 'refunded'])],
            'provider' => ['nullable', 'string', 'max:60', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('date_from') ? ['after_or_equal:date_from'] : [])],
        ];
    }

    protected function getRedirectUrl(): string
    {
        return url()->current();
    }

    public function filterQuery(Builder $query, array $columns, array $filters = []): Builder
    {
        $data = $this->validated();
        if (isset($data['q']) && trim($data['q']) !== '' && $columns !== []) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($data['q'])).'%';
            $query->where(function ($search) use ($columns, $term) {
                foreach ($columns as $column) {
                    $search->orWhereRaw("$column LIKE ? ESCAPE '!'", [$term]);
                }
            });
        }
        foreach ($filters as $input => $column) {
            if (isset($data[$input])) {
                $query->where($column, $data[$input]);
            }
        }
        if (isset($data['date_from'])) {
            $query->where('created_at', '>=', $data['date_from'].' 00:00:00');
        }
        if (isset($data['date_to'])) {
            $query->where('created_at', '<', Carbon::parse($data['date_to'])->addDay()->startOfDay());
        }

        return $query;
    }
}
