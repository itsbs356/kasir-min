@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $rupiah = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
    $maxWeekly = max($weeklyRevenue->max('total'), 1);
@endphp

<div class="page-header">
    <div>
        <span class="eyebrow">Ringkasan</span>
        <h1>Dashboard minimarket</h1>
    </div>
    <a class="btn btn-secondary" href="{{ route('reports.index') }}">Lihat laporan</a>
</div>

<div class="stats-grid">
    <article class="stat-card accent-teal">
        <span>Penjualan hari ini</span>
        <strong>{{ $rupiah($todaySales) }}</strong>
        <small>{{ $todayTransactions }} transaksi selesai</small>
    </article>
    <article class="stat-card accent-amber">
        <span>Penjualan bulan ini</span>
        <strong>{{ $rupiah($monthSales) }}</strong>
        <small>Akumulasi sejak awal bulan</small>
    </article>
    <article class="stat-card accent-rose">
        <span>Stok menipis</span>
        <strong>{{ $lowStockCount }}</strong>
        <small>Produk perlu restock</small>
    </article>
    <article class="stat-card accent-indigo">
        <span>Nilai inventori</span>
        <strong>{{ $rupiah($inventoryValue) }}</strong>
        <small>Berdasarkan harga modal</small>
    </article>
</div>

<div class="content-grid two-columns">
    <section class="panel">
        <div class="panel-header">
            <div>
                <span class="eyebrow">7 hari terakhir</span>
                <h2>Tren omzet</h2>
            </div>
        </div>
        <div class="bar-chart">
            @foreach ($weeklyRevenue as $day)
                <div class="bar-item">
                    <div class="bar-track">
                        <span style="height: {{ max(($day['total'] / $maxWeekly) * 100, $day['total'] > 0 ? 8 : 2) }}%"></span>
                    </div>
                    <small>{{ $day['label'] }}</small>
                </div>
            @endforeach
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <span class="eyebrow">30 hari</span>
                <h2>Produk terlaris</h2>
            </div>
        </div>
        <div class="rank-list">
            @forelse ($topProducts as $product)
                <div class="rank-row">
                    <span>{{ $loop->iteration }}</span>
                    <div>
                        <strong>{{ $product->product_name }}</strong>
                        <small>{{ $product->total_quantity }} item terjual</small>
                    </div>
                    <b>{{ $rupiah($product->total_revenue) }}</b>
                </div>
            @empty
                <p class="empty-state">Belum ada transaksi pada 30 hari terakhir.</p>
            @endforelse
        </div>
    </section>
</div>

<div class="content-grid two-columns">
    <section class="panel">
        <div class="panel-header">
            <div>
                <span class="eyebrow">Aktivitas</span>
                <h2>Transaksi terbaru</h2>
            </div>
            <a href="{{ route('reports.index') }}">Semua</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentSales as $sale)
                        <tr>
                            <td><a href="{{ route('sales.show', $sale) }}">{{ $sale->invoice_number }}</a></td>
                            <td>{{ $sale->customer?->name ?? 'Umum' }}</td>
                            <td>{{ $rupiah($sale->grand_total) }}</td>
                            <td>{{ $sale->sold_at->format('d M H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty-cell">Belum ada transaksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <span class="eyebrow">Inventori</span>
                <h2>Perlu restock</h2>
            </div>
            <a href="{{ route('reports.stock', ['filter' => 'low']) }}">Detail</a>
        </div>
        <div class="stock-list">
            @forelse ($lowStockProducts as $product)
                <div class="stock-row">
                    <div>
                        <strong>{{ $product->name }}</strong>
                        <small>{{ $product->category?->name ?? 'Tanpa kategori' }}</small>
                    </div>
                    <span class="badge badge-danger">{{ $product->stock }} / {{ $product->min_stock }}</span>
                </div>
            @empty
                <p class="empty-state">Stok masih dalam batas aman.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
