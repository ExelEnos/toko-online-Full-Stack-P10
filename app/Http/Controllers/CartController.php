<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    // ─── index(): Tampilkan halaman cart ──────────────────────────
    public function index(): Response
    {
        $items = CartItem::where('user_id', auth()->id())
            ->with('product')
            ->get();

        return Inertia::render('Cart', compact('items'));
    }

    // ─── store(): Tambah produk ke cart ───────────────────────────
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'qty' => 'integer|min:1|max:99',
        ]);

        $product = Product::findOrFail($request->product_id);

        abort_if($product->stock < 1, 422,
            'Stok ' . $product->name . ' habis.');

        abort_if($product->status !== 'active', 422,
            'Produk tidak tersedia.');

        // updateOrCreate: jika sudah ada -> tambah qty, jika belum -> insert baru
        CartItem::updateOrCreate(
            [
                'user_id' => auth()->id(),
                'product_id' => $request->product_id,
            ],
            [
                'qty' => DB::raw('qty + ' . ($request->qty ?? 1))
            ]
        );

        return back()->with('success',
            $product->name . ' ditambahkan ke keranjang.');
    }

    // ─── update(): Ubah qty satu item ─────────────────────────────
    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        abort_if($cartItem->user_id !== auth()->id(), 403,
            'Bukan item Anda.');

        $request->validate(['qty' => 'required|integer|min:1|max:99']);

        abort_if(
            $cartItem->product->stock < $request->qty,
            422,
            'Stok tidak mencukupi. Tersisa ' . $cartItem->product->stock . ' unit.'
        );

        $cartItem->update(['qty' => $request->qty]);

        return back()->with('success', 'Jumlah item diperbarui.');
    }

    // ─── destroy(): Hapus item dari cart ──────────────────────────
    public function destroy(CartItem $cartItem): RedirectResponse
    {
        abort_if($cartItem->user_id !== auth()->id(), 403,
            'Bukan item Anda.');

        $cartItem->delete();

        return back()->with('success', 'Item dihapus dari keranjang.');
    }
}
