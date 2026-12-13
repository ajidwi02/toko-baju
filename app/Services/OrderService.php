<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderStatusException;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Batalkan order pending_payment dan kembalikan stok.
     * Idempotent-guard: status dicek pada baris yang dikunci.
     */
    public function cancel(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $locked = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== OrderStatus::PENDING_PAYMENT) {
                throw new InvalidOrderStatusException('Pesanan ini tidak dapat dibatalkan.');
            }

            $items = $locked->items()
                ->orderBy('product_variant_id')
                ->get();

            foreach ($items as $item) {
                ProductVariant::query()
                    ->whereKey($item->product_variant_id)
                    ->increment('stock', $item->quantity);
            }

            $locked->update(['status' => OrderStatus::CANCELLED]);

            return $locked;
        });
    }
}
