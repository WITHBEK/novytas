<?php

namespace App\Models;

use App\OrderStatus;
use App\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'user_id', 'courier_id', 'claimed_at', 'shipped_at', 'delivered_at', 'delivery_confirmed_at', 'delivery_confirmed_by', 'payment_status', 'paid_at', 'guest_token_hash', 'checkout_token', 'stock_state', 'reservation_expires_at', 'attention_reason'];

    protected $hidden = ['guest_token_hash', 'checkout_token'];

    protected function casts(): array
    {
        return ['order_status' => OrderStatus::class, 'subtotal' => 'integer', 'delivery_fee' => 'integer', 'total_amount' => 'integer', 'paid_at' => 'datetime', 'reservation_expires_at' => 'datetime', 'claimed_at' => 'datetime', 'shipped_at' => 'datetime', 'delivered_at' => 'datetime', 'delivery_confirmed_at' => 'datetime'];
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid->value;
    }

    public function attentionLabel(): ?string
    {
        return match ($this->attention_reason) {
            'stock_shortage' => 'Төлбөр орсон ч нөөц дутуу. Нөөц нэмэх эсвэл мөнгийг буцаах шаардлагатай.',
            'paid_after_cancel' => 'Цуцлагдсан захиалгад төлбөр орсон. Мөнгийг буцаах шаардлагатай.',
            default => null,
        };
    }

    public function getTotalAttribute(): int
    {
        return (int) $this->total_amount;
    }

    public function setTotalAttribute(int $value): void
    {
        $this->attributes['total_amount'] = $value;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'courier_id');
    }

    public function deliveryConfirmer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'delivery_confirmed_by');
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
