<?php

namespace App\Services;

use App\Exceptions\OutOfStockException;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;

class CartService
{
    /**
     * Item keranjang milik user, eager load varian + produk (hindari N+1).
     */
    public function itemsFor(int $userId): Collection
    {
        return CartItem::query()
            ->where('user_id', $userId)
            ->with(['variant.product.primaryImage'])
            ->orderBy('id')
            ->get();
    }

    /**
     * Total dari harga di database; item tanpa produk (soft-deleted) tidak dihitung.
     */
    public function total(Collection $items): int
    {
        return (int) $items->sum(function (CartItem $item) {
            if ($item->variant === null || $item->variant->product === null) {
                return 0;
            }

            return $item->variant->product->price * $item->quantity;
        });
    }

    /**
     * Badge navbar: satu query SUM. Hanya dipanggil untuk user login.
     */
    public function itemCount(int $userId): int
    {
        return (int) CartItem::query()
            ->where('user_id', $userId)
            ->sum('quantity');
    }

    /**
     * Tambah item; jika varian sudah ada, quantity ditambahkan (bukan baris baru).
     */
    public function add(int $userId, ProductVariant $variant, int $quantity): void
    {
        $existing = CartItem::query()
            ->where('user_id', $userId)
            ->where('product_variant_id', $variant->id)
            ->first();

        $currentQuantity = $existing ? $existing->quantity : 0;
        $newQuantity = $currentQuantity + $quantity;

        if ($newQuantity > $variant->stock) {
            throw new OutOfStockException(
                'Jumlah melebihi stok yang tersedia ('.$variant->stock.').'
            );
        }

        CartItem::updateOrCreate(
            [
                'user_id' => $userId,
                'product_variant_id' => $variant->id,
            ],
            ['quantity' => $newQuantity]
        );
    }

    /**
     * Ubah quantity satu item; tidak boleh melebihi stok varian.
     */
    public function updateQuantity(CartItem $item, int $quantity): void
    {
        $item->loadMissing('variant');

        if ($quantity > $item->variant->stock) {
            throw new OutOfStockException(
                'Jumlah melebihi stok yang tersedia ('.$item->variant->stock.').'
            );
        }

        $item->update(['quantity' => $quantity]);
    }
}
