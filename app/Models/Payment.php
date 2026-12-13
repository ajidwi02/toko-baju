<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'gateway',
        'gateway_order_id',
        'snap_token',
        'transaction_id',
        'payment_type',
        'gross_amount',
        'status',
        'transaction_time',
        'settled_at',
    ];

    protected $casts = [
        'gross_amount' => 'integer',
        'transaction_time' => 'datetime',
        'settled_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function notifications()
    {
        return $this->hasMany(PaymentNotification::class);
    }
}
