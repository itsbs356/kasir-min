@extends('layouts.app')

@section('title', 'Tambah Produk')

@section('content')
<div class="page-header">
    <div>
        <span class="eyebrow">Inventori</span>
        <h1>Tambah produk</h1>
    </div>
</div>

@include('products._form')
@endsection
