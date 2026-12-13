<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentNotification extends Model
{
    // Tabel append-only: hanya created_at, tanpa updated_at
    const UPDATED_AT = null;

    protected $fillable = [
        'payment_id',
        'transaction_status',
        'fraud_status',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }
}
