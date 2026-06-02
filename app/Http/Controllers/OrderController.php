<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with('items')
            ->latest()
            ->paginate(10);

        return Inertia::render('Orders/Index', compact('orders'));
    }

    public function show(Request $request, Order $order): Response
    {
        abort_if($order->user_id !== $request->user()->id, 403, 'Bukan pesanan Anda.');

        $order->load(['items.product', 'buyer']);

        return Inertia::render('Orders/Show', compact('order'));
    }
}