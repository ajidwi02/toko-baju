<?php

namespace App\Http\Controllers;

use App\Exceptions\EmptyCartException;
use App\Exceptions\OutOfStockException;
use App\Http\Requests\StoreCheckoutRequest;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function index(Request $request, CartService $cart)
    {
        $items = $cart->itemsFor($request->user()->id);

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        $addresses = $request->user()->addresses()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        if ($addresses->isEmpty()) {
            return redirect()->route('addresses.create')
                ->with('error', 'Tambahkan alamat pengiriman terlebih dahulu.');
        }

        $subtotal = $cart->total($items);
        $shippingCost = (int) config('shop.flat_shipping_cost');
        $total = $subtotal + $shippingCost;
        $selectedAddressId = $this->resolveSelectedAddressId($request, $addresses);

        return view('checkout.index', compact(
            'items',
            'addresses',
            'subtotal',
            'shippingCost',
            'total',
            'selectedAddressId'
        ));
    }

    public function store(StoreCheckoutRequest $request, CheckoutService $checkout)
    {
        $address = $request->user()->addresses()
            ->findOrFail($request->validated()['address_id']);

        try {
            $order = $checkout->checkout($request->user(), $address);
        } catch (EmptyCartException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        } catch (OutOfStockException $e) {
            return redirect()->route('checkout.index')->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order->order_number)
            ->with('success', 'Pesanan berhasil dibuat.');
    }

    /**
     * Alamat terpilih: ?address=ID (jika milik user) -> default -> pertama.
     */
    private function resolveSelectedAddressId(Request $request, $addresses): int
    {
        $candidate = (int) $request->query('address', 0);

        if ($candidate > 0 && $addresses->contains('id', $candidate)) {
            return $candidate;
        }

        $default = $addresses->firstWhere('is_default', true);

        return $default ? $default->id : $addresses->first()->id;
    }
}
