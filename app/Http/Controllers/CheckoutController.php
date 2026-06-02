<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function index(Request $request): Response
    {
        $sampleItems = Product::where('status', 'active')
            ->take(2)->get()
            ->map(fn($p) => [
                'product_id'    => $p->id,
                'product_name'  => $p->name,
                'price'         => $p->price,
                'qty'           => 1,
                'product_image' => $p->image,
            ]);

        return Inertia::render('Checkout', [
            'items' => $sampleItems,
            'total' => $sampleItems->sum(fn($i) => $i['price'] * $i['qty']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipping_address'      => 'required|string|max:500',
            'phone'                 => 'required|string|max:20',
            'notes'                 => 'nullable|string|max:500',
            'items'                 => 'required|array|min:1',
            'items.*.product_id'    => 'required|exists:products,id',
            'items.*.qty'           => 'required|integer|min:1',
        ]);

        try {
            $order = DB::transaction(function () use ($validated, $request) {
                $total      = 0;
                $orderItems = [];

                foreach ($validated['items'] as $item) {
                    $product = Product::lockForUpdate()
                        ->findOrFail($item['product_id']);

                    if ($product->stock < $item['qty']) {
                        throw new \Exception(
                            'Stok ' . $product->name . ' tidak mencukupi. ' .
                            'Tersisa ' . $product->stock . ' unit.'
                        );
                    }

                    $product->decrement('stock', $item['qty']);

                    $total += $product->price * $item['qty'];

                    $orderItems[] = [
                        'product_id'    => $product->id,
                        'product_name'  => $product->name,
                        'price'         => $product->price,
                        'qty'           => $item['qty'],
                        'product_image' => $product->image,
                    ];
                }

                $order = Order::create([
                    'user_id'          => $request->user()->id,
                    'order_number'     => Order::generateNumber(),
                    'status'           => Order::STATUS_PENDING,
                    'total_amount'     => $total,
                    'shipping_address' => $validated['shipping_address'],
                    'phone'            => $validated['phone'],
                    'notes'            => $validated['notes'] ?? null,
                ]);

                $order->items()->createMany($orderItems);

                return $order;
            });

            return redirect()->route('orders.show', $order)
                ->with('success', 'Pesanan berhasil dibuat! ' . $order->order_number);

        } catch (\Exception $e) {
            return back()->withErrors(['checkout' => $e->getMessage()])
                ->withInput();
        }
    }
}