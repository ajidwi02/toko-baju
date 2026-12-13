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

    public static function label(string $status): string
    {
        $labels = [
            self::PENDING_PAYMENT => 'Menunggu Pembayaran',
            self::PAID => 'Dibayar',
            self::PROCESSING => 'Diproses',
            self::SHIPPED => 'Dikirim',
            self::COMPLETED => 'Selesai',
            self::CANCELLED => 'Dibatalkan',
            self::EXPIRED => 'Kedaluwarsa',
        ];

        return $labels[$status] ?? $status;
    }
}
