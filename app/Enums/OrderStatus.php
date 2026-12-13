<?php

namespace App\Enums;

final class OrderStatus
{
    const PENDING_PAYMENT = 'pending_payment';
    const PAID = 'paid';
    const PROCESSING = 'processing';
    const SHIPPED = 'shipped';
    const COMPLETED = 'completed';
    const CANCELLED = 'cancelled';
    const EXPIRED = 'expired';

    public static function all()
    {
        return [
            self::PENDING_PAYMENT,
            self::PAID,
            self::PROCESSING,
            self::SHIPPED,
            self::COMPLETED,
            self::CANCELLED,
            self::EXPIRED,
        ];
    }
}
