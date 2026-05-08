@extends('layouts.app')

@section('title', 'Edit Produk')

@section('content')
<div class="page-header">
    <div>
        <span class="eyebrow">Inventori</span>
        <h1>Edit produk</h1>
    </div>
    <span class="badge {{ $product->is_active ? 'badge-success' : 'badge-muted' }}">
        {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
    </span>
</div>

@include('products._form')
@endsection
