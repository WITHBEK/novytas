<?php

namespace App;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Төлбөр хүлээгдэж байна', self::Paid => 'Төлбөр төлөгдсөн',
            self::Failed => 'Төлбөр амжилтгүй', self::Cancelled => 'Төлбөр цуцлагдсан',
            self::Refunded => 'Төлбөр буцаагдсан', self::Expired => 'Төлбөрийн хугацаа дууссан',
        };
    }
}
