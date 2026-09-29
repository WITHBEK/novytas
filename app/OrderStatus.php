<?php

namespace App;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function next(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Processing, self::Cancelled],
            self::Processing => [self::Shipped],
            self::Shipped => [self::Delivered],
            default => [],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Хүлээгдэж буй', self::Confirmed => 'Баталгаажсан',
            self::Processing => 'Бэлтгэж буй', self::Shipped => 'Хүргэлтэд гарсан',
            self::Delivered => 'Хүргэгдсэн', self::Cancelled => 'Цуцлагдсан',
        };
    }
}
