<?php

namespace App\Models;

use App\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'payment_status', 'paid_at', 'guest_token_hash', 'checkout_token'];

    protected $hidden = ['guest_token_hash', 'checkout_token'];

    protected function casts(): array
    {
        return ['order_status' => OrderStatus::class, 'subtotal' => 'integer', 'delivery_fee' => 'integer', 'total_amount' => 'integer', 'paid_at' => 'datetime'];
    }

    public function getTotalAttribute(): int
    {
        return (int) $this->total_amount;
    }

    public function setTotalAttribute(int $value): void
    {
        $this->attributes['total_amount'] = $value;
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeVerifiedPaid(Builder $query): Builder
    {
        return $query->where('payment_status', 'paid')->whereNotNull('paid_at')
            ->whereHas('payments', fn (Builder $payment) => $payment->where('status', 'paid')->whereNotNull('verified_at')->whereNotNull('paid_at'));
    }
}
