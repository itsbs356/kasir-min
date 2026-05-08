@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
<div class="page-header">
    <div>
        <span class="eyebrow">Master data</span>
        <h1>Kategori produk</h1>
    </div>
</div>

<div class="content-grid category-layout">
    <form class="panel form-panel" method="post" action="{{ route('categories.store') }}">
        @csrf
        <div class="panel-header">
            <div>
                <span class="eyebrow">Baru</span>
                <h2>Tambah kategori</h2>
            </div>
        </div>

        <label class="field">
            <span>Nama kategori</span>
            <input type="text" name="name" value="{{ old('name') }}" required>
        </label>

        <label class="field">
            <span>Warna label</span>
            <input type="color" name="color" value="{{ old('color', '#2563eb') }}" required>
        </label>

        <label class="field">
            <span>Deskripsi</span>
            <textarea name="description" rows="4">{{ old('description') }}</textarea>
        </label>

        <label class="check-field">
            <input type="checkbox" name="is_active" value="1" checked>
            <span>Kategori aktif</span>
        </label>

        <button class="btn btn-primary" type="submit">Tambah Kategori</button>
    </form>

    <section class="panel">
        <div class="panel-header">
            <div>
                <span class="eyebrow">Daftar</span>
                <h2>Kategori tersimpan</h2>
            </div>
        </div>

        <div class="category-list">
            @forelse ($categories as $item)
                <div class="category-item">
                    <form method="post" action="{{ route('categories.update', $item) }}" class="category-edit-form">
                        @csrf
                        @method('PUT')
                        <input type="color" name="color" value="{{ $item->color }}" aria-label="Warna kategori">
                        <input type="text" name="name" value="{{ $item->name }}" required>
                        <input type="text" name="description" value="{{ $item->description }}" placeholder="Deskripsi">
                        <label class="mini-check">
                            <input type="checkbox" name="is_active" value="1" @checked($item->is_active)>
                            Aktif
                        </label>
                        <span class="badge badge-muted">{{ $item->products_count }} produk</span>
                        <button class="btn btn-small btn-secondary" type="submit">Simpan</button>
                    </form>
                    <form method="post" action="{{ route('categories.destroy', $item) }}" onsubmit="return confirm('Hapus atau nonaktifkan kategori ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-small btn-danger" type="submit">Hapus</button>
                    </form>
                </div>
            @empty
                <p class="empty-state">Belum ada kategori.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
