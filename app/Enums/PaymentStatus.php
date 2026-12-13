<?php

namespace App\Enums;

final class PaymentStatus
{
    const PENDING = 'pending';
    const SETTLEMENT = 'settlement';
    const CAPTURE = 'capture';
    const DENY = 'deny';
    const CANCEL = 'cancel';
    const EXPIRE = 'expire';
    const FAILURE = 'failure';
    const REFUND = 'refund';

    public static function all()
    {
        return [
            self::PENDING,
            self::SETTLEMENT,
            self::CAPTURE,
            self::DENY,
            self::CANCEL,
            self::EXPIRE,
            self::FAILURE,
            self::REFUND,
        ];
    }
}
