<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/kasir', [PosController::class, 'index'])->name('pos.index');
Route::post('/kasir/checkout', [PosController::class, 'store'])->name('pos.store');
Route::get('/transaksi/{sale}', [PosController::class, 'show'])->name('sales.show');

Route::resource('produk', ProductController::class)
    ->parameters(['produk' => 'product'])
    ->names('products');

Route::resource('kategori', CategoryController::class)
    ->except(['show', 'create', 'edit'])
    ->parameters(['kategori' => 'category'])
    ->names('categories');

Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
Route::get('/laporan/kirim-wa', [ReportController::class, 'sendSalesToWhatsApp'])->name('reports.sales.whatsapp');
Route::get('/laporan/stok', [ReportController::class, 'stock'])->name('reports.stock');
Route::get('/laporan/stok/kirim-wa', [ReportController::class, 'sendStockToWhatsApp'])->name('reports.stock.whatsapp');
