@extends('layouts.app')

@section('title', 'Produk')

@section('content')
@php
    $rupiah = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
@endphp

<div class="page-header">
    <div>
        <span class="eyebrow">Inventori</span>
        <h1>Produk</h1>
    </div>
    <a class="btn btn-primary" href="{{ route('products.create') }}">Tambah Produk</a>
</div>

<form class="panel filter-bar" method="get" action="{{ route('products.index') }}">
    <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama, SKU, atau barcode">
    <select name="category_id">
        <option value="">Semua kategori</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
        @endforeach
    </select>
    <select name="status">
        <option value="">Semua status</option>
        <option value="active" @selected(request('status') === 'active')>Aktif</option>
        <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
    </select>
    <select name="stock">
        <option value="">Semua stok</option>
        <option value="low" @selected(request('stock') === 'low')>Stok menipis</option>
    </select>
    <button class="btn btn-secondary" type="submit">Filter</button>
    <a class="btn btn-ghost" href="{{ route('products.index') }}">Reset</a>
</form>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Harga jual</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th class="actions-cell">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            <strong>{{ $product->name }}</strong>
                            <small>{{ $product->sku }} @if($product->barcode) / {{ $product->barcode }} @endif</small>
                        </td>
                        <td>{{ $product->category?->name ?? '-' }}</td>
                        <td>{{ $rupiah($product->selling_price) }}</td>
                        <td>
                            <span class="badge {{ $product->isLowStock() ? 'badge-danger' : 'badge-success' }}">
                                {{ $product->stock }} {{ $product->unit }}
                            </span>
                        </td>
                        <td>{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="actions-cell">
                            <a class="btn btn-small btn-secondary" href="{{ route('products.edit', $product) }}">Edit</a>
                            <form method="post" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Hapus atau nonaktifkan produk ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-small btn-danger" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-cell">Produk belum tersedia.</td>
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
