@extends('layouts.app')

@section('title', 'Laporan Stok')

@section('content')
@php
    $rupiah = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
@endphp

<div class="page-header">
    <div>
        <span class="eyebrow">Inventori</span>
        <h1>Laporan stok</h1>
    </div>
    <div class="button-row">
        <a class="btn btn-primary" href="{{ route('reports.stock.whatsapp', request()->query()) }}" target="_blank" rel="noopener">
            Kirim WA Bos
        </a>
        <a class="btn btn-secondary" href="{{ route('reports.index') }}">Laporan Penjualan</a>
    </div>
</div>

<div class="stats-grid">
    <article class="stat-card accent-teal">
        <span>Total produk</span>
        <strong>{{ $summary['products'] }}</strong>
        <small>Semua status</small>
    </article>
    <article class="stat-card accent-amber">
        <span>Total unit stok</span>
        <strong>{{ number_format($summary['stock_units'], 0, ',', '.') }}</strong>
        <small>Akumulasi seluruh produk</small>
    </article>
    <article class="stat-card accent-rose">
        <span>Stok menipis</span>
        <strong>{{ $summary['low_stock'] }}</strong>
        <small>Perlu pembelian ulang</small>
    </article>
    <article class="stat-card accent-indigo">
        <span>Nilai inventori</span>
        <strong>{{ $rupiah($summary['inventory_value']) }}</strong>
        <small>Berdasarkan modal</small>
    </article>
</div>

<form class="panel filter-bar" method="get" action="{{ route('reports.stock') }}">
    <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari produk, SKU, atau barcode">
    <select name="filter">
        <option value="">Semua stok</option>
        <option value="low" @selected(request('filter') === 'low')>Stok menipis</option>
    </select>
    <button class="btn btn-secondary" type="submit">Filter</button>
    <a class="btn btn-ghost" href="{{ route('reports.stock') }}">Reset</a>
</form>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                    <th>Minimum</th>
                    <th>Modal</th>
                    <th>Nilai stok</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            <strong>{{ $product->name }}</strong>
                            <small>{{ $product->sku }}</small>
                        </td>
                        <td>{{ $product->category?->name ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $product->isLowStock() ? 'badge-danger' : 'badge-success' }}">
                                {{ $product->stock }} {{ $product->unit }}
                            </span>
                        </td>
                        <td>{{ $product->min_stock }} {{ $product->unit }}</td>
                        <td>{{ $rupiah($product->cost_price) }}</td>
                        <td>{{ $rupiah($product->stock * $product->cost_price) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-cell">Data stok tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">
        {{ $products->links() }}
    </div>
</section>
@endsection
