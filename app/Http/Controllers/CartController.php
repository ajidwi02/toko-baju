<?php

namespace App\Http\Controllers;

use App\Exceptions\OutOfStockException;
use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request, CartService $cart)
    {
        $items = $cart->itemsFor($request->user()->id);
        $total = $cart->total($items);

        return view('cart.index', compact('items', 'total'));
    }

    public function store(StoreCartItemRequest $request, CartService $cart)
    {
        $data = $request->validated();

        $variant = ProductVariant::query()
            ->with('product')
            ->findOrFail($data['product_variant_id']);
        $product = $variant->product;

        if (! $variant->is_active || $product === null || ! $product->is_active) {
            return back()->with('error', 'Varian produk tidak tersedia.');
        }

        try {
            $cart->add($request->user()->id, $variant, (int) $data['quantity']);
        } catch (OutOfStockException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Produk ditambahkan ke keranjang.');
    }

    public function update(UpdateCartItemRequest $request, CartItem $item, CartService $cart)
    {
        $this->ensureOwnedByCurrentUser($item);

        $data = $request->validated();

        try {
            $cart->updateQuantity($item, (int) $data['quantity']);
        } catch (OutOfStockException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('cart.index')->with('success', 'Jumlah item diperbarui.');
    }

    public function destroy(CartItem $item)
    {
        $this->ensureOwnedByCurrentUser($item);

        $item->delete();

        return redirect()->route('cart.index')->with('success', 'Item dihapus dari keranjang.');
    }

    private function ensureOwnedByCurrentUser(CartItem $item): void
    {
        abort_unless((int) $item->user_id === (int) auth()->id(), 404);
    }
}
