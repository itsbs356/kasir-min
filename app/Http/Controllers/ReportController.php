<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->reportPeriod($request);
        $baseQuery = Sale::with('customer')->whereBetween('sold_at', [$from, $to]);
        $summary = $this->salesSummary($baseQuery);
        $paymentBreakdown = $this->paymentBreakdown($baseQuery);
        $topProducts = $this->topProducts($from, $to);
        $sales = $baseQuery->latest('sold_at')->paginate(15)->withQueryString();

        return view('reports.index', compact('from', 'to', 'summary', 'paymentBreakdown', 'topProducts', 'sales'));
    }

    public function stock(Request $request)
    {
        $products = $this->stockQuery($request)->paginate(20)->withQueryString();
        $summary = $this->stockSummary();

        return view('reports.stock', compact('products', 'summary'));
    }

    public function sendSalesToWhatsApp(Request $request)
    {
        [$from, $to] = $this->reportPeriod($request);
        $baseQuery = Sale::with('customer')->whereBetween('sold_at', [$from, $to]);
        $summary = $this->salesSummary($baseQuery);
        $paymentBreakdown = $this->paymentBreakdown($baseQuery);
        $topProducts = $this->topProducts($from, $to);

        $sales = (clone $baseQuery)
            ->with(['items.product'])
            ->latest('sold_at')
            ->get();

        $message = $this->salesWhatsAppMessage($from, $to, $summary, $paymentBreakdown, $topProducts, $sales);

        return redirect()->away($this->whatsAppUrl($message));
    }

    public function sendStockToWhatsApp(Request $request)
    {
        $products = $this->stockQuery($request)->get();
        $summary = $this->stockSummary();
        $message = $this->stockWhatsAppMessage($request, $summary, $products);

        return redirect()->away($this->whatsAppUrl($message));
    }

    private function reportPeriod(Request $request): array
    {
        $from = $request->filled('from')
            ? Carbon::parse($request->input('from'))->startOfDay()
            : now()->subDays(29)->startOfDay();
        $to = $request->filled('to')
            ? Carbon::parse($request->input('to'))->endOfDay()
            : now()->endOfDay();

        return [$from, $to];
    }

    private function salesSummary($baseQuery): array
    {
        return [
            'revenue' => (clone $baseQuery)->sum('grand_total'),
            'transactions' => (clone $baseQuery)->count(),
            'discount' => (clone $baseQuery)->sum('discount'),
            'tax' => (clone $baseQuery)->sum('tax'),
        ];
    }

    private function paymentBreakdown($baseQuery)
    {
        return (clone $baseQuery)
            ->select('payment_method', DB::raw('COUNT(*) as total_transactions'), DB::raw('SUM(grand_total) as revenue'))
            ->groupBy('payment_method')
            ->orderByDesc('revenue')
            ->get();
    }

    private function topProducts(Carbon $from, Carbon $to)
    {
        return SaleItem::query()
            ->select('product_name', DB::raw('SUM(quantity) as quantity'), DB::raw('SUM(line_total) as revenue'))
            ->whereHas('sale', fn ($query) => $query->whereBetween('sold_at', [$from, $to]))
            ->groupBy('product_name')
            ->orderByDesc('quantity')
            ->take(10)
            ->get();
    }

    private function stockQuery(Request $request)
    {
        $query = Product::with('category')->orderBy('name');

        if ($request->query('filter') === 'low') {
            $query->lowStock();
        }

        if ($search = $request->query('search')) {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    private function stockSummary(): array
    {
        return [
            'products' => Product::count(),
            'stock_units' => Product::sum('stock'),
            'low_stock' => Product::lowStock()->count(),
            'inventory_value' => Product::select(DB::raw('COALESCE(SUM(stock * cost_price), 0) as value'))->value('value'),
        ];
    }

    private function salesWhatsAppMessage(Carbon $from, Carbon $to, array $summary, $paymentBreakdown, $topProducts, $sales): string
    {
        $paymentLabels = [
            'cash' => 'Tunai',
            'qris' => 'QRIS',
            'debit' => 'Debit',
            'credit' => 'Kartu kredit',
            'transfer' => 'Transfer',
        ];

        $lines = [
            '*LAPORAN PENJUALAN MINIMARKET POS*',
            'Periode: ' . $from->format('d M Y') . ' - ' . $to->format('d M Y'),
            'Dibuat: ' . now()->format('d M Y H:i'),
            '',
            '*Ringkasan*',
            'Transaksi: ' . number_format($summary['transactions'], 0, ',', '.'),
            'Omzet: ' . $this->rupiah($summary['revenue']),
            'Diskon: ' . $this->rupiah($summary['discount']),
            'Pajak: ' . $this->rupiah($summary['tax']),
            'Rata-rata: ' . $this->rupiah($summary['transactions'] ? $summary['revenue'] / $summary['transactions'] : 0),
            '',
            '*Metode Bayar*',
        ];

        if ($paymentBreakdown->isEmpty()) {
            $lines[] = '- Tidak ada transaksi';
        } else {
            foreach ($paymentBreakdown as $payment) {
                $lines[] = sprintf(
                    '- %s: %d transaksi / %s',
                    $paymentLabels[$payment->payment_method] ?? $payment->payment_method,
                    $payment->total_transactions,
                    $this->rupiah($payment->revenue)
                );
            }
        }

        $lines[] = '';
        $lines[] = '*Produk Terlaris*';

        if ($topProducts->isEmpty()) {
            $lines[] = '- Belum ada produk terjual';
        } else {
            foreach ($topProducts as $index => $product) {
                $lines[] = sprintf(
                    '%d. %s - %d item / %s',
                    $index + 1,
                    $product->product_name,
                    $product->quantity,
                    $this->rupiah($product->revenue)
                );
            }
        }

        $lines[] = '';
        $lines[] = '*Detail Transaksi*';

        if ($sales->isEmpty()) {
            $lines[] = '- Tidak ada transaksi pada periode ini';
        } else {
            foreach ($sales as $index => $sale) {
                $buyer = $sale->customer?->name ?? 'Pelanggan umum';
                $lines[] = sprintf(
                    '%d. %s | %s',
                    $index + 1,
                    $sale->invoice_number,
                    $sale->sold_at->format('d M Y H:i')
                );
                $lines[] = '   Pembeli: ' . $buyer;
                $lines[] = '   Kasir: ' . $sale->cashier_name;
                $lines[] = '   Bayar: ' . ($paymentLabels[$sale->payment_method] ?? $sale->payment_method);

                foreach ($sale->items as $item) {
                    $unit = $item->product?->unit ?? 'pcs';
                    $stockAfter = $item->stock_after ?? $item->product?->stock;
                    $lines[] = sprintf(
                        '   - %s (%s): %d %s x %s = %s | stok sisa %s %s',
                        $item->product_name,
                        $item->product_sku,
                        $item->quantity,
                        $unit,
                        $this->rupiah($item->unit_price),
                        $this->rupiah($item->line_total),
                        $stockAfter ?? '-',
                        $unit
                    );
                }

                $lines[] = '   Subtotal: ' . $this->rupiah($sale->subtotal);
                $lines[] = '   Diskon: ' . $this->rupiah($sale->discount);
                $lines[] = '   Pajak: ' . $this->rupiah($sale->tax);
                $lines[] = '   Total: ' . $this->rupiah($sale->grand_total);
                $lines[] = '   Dibayar: ' . $this->rupiah($sale->paid_amount);
                $lines[] = '   Kembalian: ' . $this->rupiah($sale->change_amount);
            }
        }

        return implode("\n", $lines);
    }

    private function stockWhatsAppMessage(Request $request, array $summary, $products): string
    {
        $lines = [
            '*LAPORAN STOK MINIMARKET POS*',
            'Dibuat: ' . now()->format('d M Y H:i'),
            'Filter: ' . ($request->query('filter') === 'low' ? 'Stok menipis' : 'Semua stok'),
        ];

        if ($request->query('search')) {
            $lines[] = 'Pencarian: ' . $request->query('search');
        }

        $lines[] = '';
        $lines[] = '*Ringkasan*';
        $lines[] = 'Total produk: ' . number_format($summary['products'], 0, ',', '.');
        $lines[] = 'Total unit stok: ' . number_format($summary['stock_units'], 0, ',', '.');
        $lines[] = 'Stok menipis: ' . number_format($summary['low_stock'], 0, ',', '.');
        $lines[] = 'Nilai inventori: ' . $this->rupiah($summary['inventory_value']);
        $lines[] = '';
        $lines[] = '*Detail Stok*';

        if ($products->isEmpty()) {
            $lines[] = '- Data stok tidak ditemukan';
        } else {
            foreach ($products as $index => $product) {
                $status = $product->isLowStock() ? 'STOK MENIPIS' : 'Aman';
                $lines[] = sprintf('%d. %s (%s)', $index + 1, $product->name, $product->sku);
                $lines[] = '   Kategori: ' . ($product->category?->name ?? '-');
                $lines[] = sprintf(
                    '   Stok: %d %s | Minimum: %d %s | %s',
                    $product->stock,
                    $product->unit,
                    $product->min_stock,
                    $product->unit,
                    $status
                );
                $lines[] = '   Harga modal: ' . $this->rupiah($product->cost_price);
                $lines[] = '   Harga jual: ' . $this->rupiah($product->selling_price);
                $lines[] = '   Nilai stok: ' . $this->rupiah($product->stock * $product->cost_price);
            }
        }

        return implode("\n", $lines);
    }

    private function whatsAppUrl(string $message): string
    {
        return 'https://wa.me/' . $this->bossNumber() . '?text=' . rawurlencode($message);
    }

    private function bossNumber(): string
    {
        $number = preg_replace('/\D+/', '', (string) config('services.whatsapp.boss_number', '085717421905'));

        if (str_starts_with($number, '0')) {
            return '62' . substr($number, 1);
        }

        return $number;
    }

    private function rupiah(float|int|string $value): string
    {
        return 'Rp ' . number_format((float) $value, 0, ',', '.');
    }
}
