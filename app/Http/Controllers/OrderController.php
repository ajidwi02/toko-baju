<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidOrderStatusException;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()->orders()
            ->with(['items.product.primaryImage'])
            ->latest()
            ->latest('id')
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function show(Request $request, $orderNumber)
    {
        $order = $request->user()->orders()
            ->with(['items.product.primaryImage'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return view('orders.show', compact('order'));
    }

    public function cancel(Request $request, $orderNumber, OrderService $orders)
    {
        $order = $request->user()->orders()
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        try {
            $orders->cancel($order);
        } catch (InvalidOrderStatusException $e) {
            return redirect()->route('orders.show', $order->order_number)
                ->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order->order_number)
            ->with('success', 'Pesanan dibatalkan.');
    }
}
