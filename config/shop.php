<?php

return [
    // Ongkir flat untuk semua pesanan (Rupiah utuh).
    'flat_shipping_cost' => (int) env('SHOP_FLAT_SHIPPING_COST', 20000),

    // Batas waktu pembayaran sejak order dibuat.
    'payment_expiry_hours' => (int) env('SHOP_PAYMENT_EXPIRY_HOURS', 24),
];
