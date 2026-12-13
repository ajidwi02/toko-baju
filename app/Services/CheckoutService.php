<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\EmptyCartException;
use App\Exceptions\OutOfStockException;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutService
{
    /**
     * Membuat order dari keranjang dalam SATU transaction.
     * Jika satu item gagal, seluruh perubahan dibatalkan.
     */
    public function checkout(User $user, Address $address): Order
    {
        return DB::transaction(function () use ($user, $address) {
            $items = CartItem::query()
                ->where('user_id', $user->id)
                ->with(['variant.product'])
                ->orderBy('product_variant_id')
                ->get();

            if ($items->isEmpty()) {
                throw new EmptyCartException('Keranjang masih kosong.');
            }

            $subtotal = 0;

            foreach ($items as $item) {
                $product = $item->variant !== null ? $item->variant->product : null;

                // Produk bisa dinonaktifkan / di-soft-delete setelah masuk keranjang.
                if ($item->variant === null || ! $item->variant->is_active || $product === null || ! $product->is_active) {
                    throw new OutOfStockException(
                        'Ada produk di keranjang yang sudah tidak tersedia. Hapus produk tersebut lalu coba lagi.'
                    );
                }

                // UPDATE atomik: stok hanya berkurang bila mencukupi.
                $affected = ProductVariant::query()
                    ->whereKey($item->product_variant_id)
                    ->where('stock', '>=', $item->quantity)
                    ->decrement('stock', $item->quantity);

                if ($affected === 0) {
                    throw new OutOfStockException('Stok tidak mencukupi untuk '.$product->name.'.');
                }

                $subtotal += $product->price * $item->quantity;
            }

            $shippingCost = (int) config('shop.flat_shipping_cost');

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'status' => OrderStatus::PENDING_PAYMENT,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total_amount' => $subtotal + $shippingCost,
                // Snapshot alamat: sengaja disalin, bukan relasi.
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'province' => $address->province,
                'city' => $address->city,
                'district' => $address->district,
                'postal_code' => $address->postal_code,
                'address_line' => $address->address_line,
                'expires_at' => now()->addHours((int) config('shop.payment_expiry_hours')),
            ]);

            foreach ($items as $item) {
                $product = $item->variant->product;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $item->product_variant_id,
                    'product_name' => $product->name,
                    'sku' => $item->variant->sku,
                    'size' => $item->variant->size,
                    'color' => $item->variant->color,
                    'price' => $product->price,
                    'quantity' => $item->quantity,
                    'subtotal' => $product->price * $item->quantity,
                ]);
            }

            // Payment pending; snap_token diisi di Fase 7 (Midtrans).
            Payment::create([
                'order_id' => $order->id,
                'gateway' => 'midtrans',
                'gateway_order_id' => $order->order_number.'-'.time(),
                'gross_amount' => $order->total_amount,
                'status' => PaymentStatus::PENDING,
            ]);

            CartItem::query()->where('user_id', $user->id)->delete();

            return $order;
        });
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
