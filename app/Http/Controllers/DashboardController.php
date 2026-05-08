<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth();

        $todaySales = Sale::whereDate('sold_at', $today)->sum('grand_total');
        $todayTransactions = Sale::whereDate('sold_at', $today)->count();
        $monthSales = Sale::where('sold_at', '>=', $monthStart)->sum('grand_total');
        $lowStockCount = Product::lowStock()->count();
        $inventoryValue = Product::select(DB::raw('COALESCE(SUM(stock * cost_price), 0) as value'))->value('value');

        $recentSales = Sale::with('customer')->latest('sold_at')->take(8)->get();
        $lowStockProducts = Product::with('category')->lowStock()->orderBy('stock')->take(8)->get();

        $topProducts = SaleItem::query()
            ->select('product_name', DB::raw('SUM(quantity) as total_quantity'), DB::raw('SUM(line_total) as total_revenue'))
            ->whereHas('sale', fn ($query) => $query->where('sold_at', '>=', now()->subDays(30)))
            ->groupBy('product_name')
            ->orderByDesc('total_quantity')
            ->take(5)
            ->get();

        $salesByDay = Sale::query()
            ->select(DB::raw('DATE(sold_at) as day'), DB::raw('SUM(grand_total) as total'))
            ->where('sold_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');

        $weeklyRevenue = collect(range(6, 0))->map(function (int $offset) use ($salesByDay) {
            $date = now()->subDays($offset);

            return [
                'label' => $date->format('d M'),
                'total' => (float) ($salesByDay[$date->toDateString()] ?? 0),
            ];
        });

        return view('dashboard', compact(
            'todaySales',
            'todayTransactions',
            'monthSales',
            'lowStockCount',
            'inventoryValue',
            'recentSales',
            'lowStockProducts',
            'topProducts',
            'weeklyRevenue'
        ));
    }
}
