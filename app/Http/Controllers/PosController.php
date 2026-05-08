<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    public function index()
    {
        $products = Product::with('category')
            ->active()
            ->orderBy('name')
            ->get();

        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();

        return view('pos.index', compact('products', 'categories', 'customers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'cart_payload' => ['required', 'json'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'cashier_name' => ['required', 'string', 'max:80'],
            'payment_method' => ['required', 'in:cash,qris,debit,credit,transfer'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $cart = collect(json_decode($validated['cart_payload'], true))
            ->filter(fn ($item) => isset($item['id'], $item['quantity']) && (int) $item['quantity'] > 0)
            ->values();

        if ($cart->isEmpty()) {
            throw ValidationException::withMessages([
                'cart_payload' => 'Keranjang masih kosong.',
            ]);
        }

        $sale = DB::transaction(function () use ($validated, $cart) {
            $subtotal = 0;
            $items = [];

            foreach ($cart as $cartItem) {
                $product = Product::query()->lockForUpdate()->find($cartItem['id']);
                $quantity = (int) $cartItem['quantity'];

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'cart_payload' => 'Produk di keranjang tidak valid atau sudah nonaktif.',
                    ]);
                }

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'cart_payload' => "Stok {$product->name} tidak cukup. Tersedia {$product->stock} {$product->unit}.",
                    ]);
                }

                $lineTotal = (float) $product->selling_price * $quantity;
                $subtotal += $lineTotal;

                $items[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                ];
            }

            $discount = min((float) ($validated['discount'] ?? 0), $subtotal);
            $taxableAmount = max($subtotal - $discount, 0);
            $tax = round($taxableAmount * ((float) ($validated['tax_percent'] ?? 0) / 100), 2);
            $grandTotal = $taxableAmount + $tax;
            $paidAmount = (float) $validated['paid_amount'];

            if ($paidAmount < $grandTotal) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Nominal bayar lebih kecil dari total transaksi.',
                ]);
            }

            $sale = Sale::create([
                'customer_id' => $validated['customer_id'] ?? null,
                'invoice_number' => $this->generateInvoiceNumber(),
                'cashier_name' => $validated['cashier_name'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'change_amount' => $paidAmount - $grandTotal,
                'payment_method' => $validated['payment_method'],
                'status' => 'completed',
                'notes' => $validated['notes'] ?? null,
                'sold_at' => now(),
            ]);

            foreach ($items as $item) {
                $product = $item['product'];
                $stockBefore = $product->stock;
                $stockAfter = $stockBefore - $item['quantity'];

                $sale->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'quantity' => $item['quantity'],
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'unit_price' => $product->selling_price,
                    'cost_price' => $product->cost_price,
                    'discount' => 0,
                    'line_total' => $item['line_total'],
                ]);

                $product->update(['stock' => $stockAfter]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'out',
                    'quantity' => $item['quantity'],
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'reference_type' => Sale::class,
                    'reference_id' => $sale->id,
                    'notes' => 'Penjualan ' . $sale->invoice_number,
                    'moved_at' => now(),
                ]);
            }

            if ($sale->customer) {
                $sale->customer->increment('points', (int) floor($grandTotal / 10000));
            }

            return $sale;
        });

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', 'Transaksi berhasil disimpan.');
    }

    public function show(Sale $sale)
    {
        $sale->load(['customer', 'items']);

        return view('pos.receipt', compact('sale'));
    }

    private function generateInvoiceNumber(): string
    {
        $prefix = 'INV-' . now()->format('Ymd') . '-';
        $latest = Sale::where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $next = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
