<?php

namespace App\Enums;

final class UserRole
{
    const ADMIN = 'admin';
    const CUSTOMER = 'customer';

    public static function all()
    {
        return [self::ADMIN, self::CUSTOMER];
    }
}
