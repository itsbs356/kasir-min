<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect([
            ['name' => 'Makanan Ringan', 'color' => '#f59e0b', 'description' => 'Snack, biskuit, dan camilan cepat saji.'],
            ['name' => 'Minuman', 'color' => '#0ea5e9', 'description' => 'Air mineral, teh, kopi, dan minuman kemasan.'],
            ['name' => 'Sembako', 'color' => '#16a34a', 'description' => 'Kebutuhan rumah tangga harian.'],
            ['name' => 'Perawatan Diri', 'color' => '#db2777', 'description' => 'Sabun, sampo, pasta gigi, dan produk kebersihan.'],
            ['name' => 'Rumah Tangga', 'color' => '#6366f1', 'description' => 'Deterjen, tisu, dan kebutuhan rumah.'],
        ])->mapWithKeys(function (array $category) {
            $model = Category::updateOrCreate(
                ['name' => $category['name']],
                $category + ['is_active' => true]
            );

            return [$category['name'] => $model];
        });

        $products = [
            ['Makanan Ringan', 'SNK-001', '8991001000011', 'Keripik Kentang Original 68g', 'pcs', 8200, 12000, 42, 10],
            ['Makanan Ringan', 'SNK-002', '8991001000012', 'Biskuit Cokelat 120g', 'pcs', 6500, 9500, 36, 8],
            ['Makanan Ringan', 'SNK-003', '8991001000013', 'Wafer Vanilla 90g', 'pcs', 4300, 7000, 55, 12],
            ['Minuman', 'DRK-001', '8992002000011', 'Air Mineral 600ml', 'botol', 2400, 4000, 96, 24],
            ['Minuman', 'DRK-002', '8992002000012', 'Teh Melati Botol 350ml', 'botol', 3600, 6000, 72, 18],
            ['Minuman', 'DRK-003', '8992002000013', 'Kopi Susu Kaleng 240ml', 'kaleng', 6800, 9500, 40, 10],
            ['Sembako', 'SMB-001', '8993003000011', 'Beras Premium 5kg', 'karung', 62000, 74500, 18, 5],
            ['Sembako', 'SMB-002', '8993003000012', 'Gula Pasir 1kg', 'kg', 13500, 16500, 28, 8],
            ['Sembako', 'SMB-003', '8993003000013', 'Minyak Goreng 1L', 'botol', 14200, 18000, 32, 8],
            ['Sembako', 'SMB-004', '8993003000014', 'Mie Instan Ayam Bawang', 'pcs', 2600, 3500, 120, 30],
            ['Perawatan Diri', 'PRW-001', '8994004000011', 'Sabun Mandi Cair 250ml', 'botol', 14500, 21000, 24, 6],
            ['Perawatan Diri', 'PRW-002', '8994004000012', 'Pasta Gigi 120g', 'pcs', 9800, 14500, 22, 6],
            ['Perawatan Diri', 'PRW-003', '8994004000013', 'Sampo Anti Ketombe 170ml', 'botol', 18500, 25500, 16, 5],
            ['Rumah Tangga', 'RMT-001', '8995005000011', 'Deterjen Bubuk 800g', 'pcs', 15800, 22500, 20, 6],
            ['Rumah Tangga', 'RMT-002', '8995005000012', 'Tisu Wajah 250 Sheet', 'pcs', 9900, 14500, 26, 8],
            ['Rumah Tangga', 'RMT-003', '8995005000013', 'Pembersih Lantai 780ml', 'botol', 11700, 17000, 14, 5],
        ];

        foreach ($products as [$categoryName, $sku, $barcode, $name, $unit, $cost, $price, $stock, $minStock]) {
            $product = Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'category_id' => $categories[$categoryName]->id,
                    'barcode' => $barcode,
                    'name' => $name,
                    'unit' => $unit,
                    'cost_price' => $cost,
                    'selling_price' => $price,
                    'stock' => $stock,
                    'min_stock' => $minStock,
                    'is_active' => true,
                ]
            );

            StockMovement::firstOrCreate(
                [
                    'product_id' => $product->id,
                    'type' => 'in',
                    'reference_type' => 'seed',
                ],
                [
                    'quantity' => $stock,
                    'stock_before' => 0,
                    'stock_after' => $stock,
                    'notes' => 'Stok awal dari seeder',
                    'moved_at' => now(),
                ]
            );
        }

        foreach ([
            ['name' => 'Pelanggan Umum', 'phone' => null],
            ['name' => 'Budi Santoso', 'phone' => '081234567801'],
            ['name' => 'Siti Aminah', 'phone' => '081234567802'],
        ] as $customer) {
            Customer::updateOrCreate(
                ['name' => $customer['name']],
                $customer + ['is_active' => true, 'points' => 0]
            );
        }
    }
}
