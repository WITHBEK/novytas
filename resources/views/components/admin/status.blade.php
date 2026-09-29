@props(['value'])
@php($status = $value instanceof \BackedEnum ? $value->value : (string) $value)
<span @class([
    'badge',
    'good' => in_array($status, ['paid', 'delivered', 'active', '1']),
    'pending' => $status === 'pending',
    'info' => in_array($status, ['confirmed', 'processing', 'shipped', 'creating']),
    'bad' => in_array($status, ['failed', 'cancelled', 'expired', '0']),
])>{{ $value instanceof \App\OrderStatus ? $value->label() : (['paid' => 'Төлөгдсөн', 'pending' => 'Хүлээгдэж буй', 'failed' => 'Амжилтгүй', 'expired' => 'Хугацаа дууссан', 'cancelled' => 'Цуцлагдсан', 'creating' => 'Үүсгэж буй', 'refunded' => 'Буцаагдсан', 'active' => 'Идэвхтэй', '1' => 'Идэвхтэй', '0' => 'Идэвхгүй'][$status] ?? $status) }}</span>
