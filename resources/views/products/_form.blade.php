@php
    $isEdit = $product->exists;
@endphp

<form method="post" action="{{ $isEdit ? route('products.update', $product) : route('products.store') }}" class="panel form-panel">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="form-grid">
        <label class="field">
            <span>Nama produk</span>
            <input type="text" name="name" value="{{ old('name', $product->name) }}" required autofocus>
        </label>

        <label class="field">
            <span>Kategori</span>
            <select name="category_id">
                <option value="">Tanpa kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </label>

        <label class="field">
            <span>SKU</span>
            <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" required>
        </label>

        <label class="field">
            <span>Barcode</span>
            <input type="text" name="barcode" value="{{ old('barcode', $product->barcode) }}">
        </label>

        <label class="field">
            <span>Satuan</span>
            <input type="text" name="unit" value="{{ old('unit', $product->unit ?? 'pcs') }}" required>
        </label>

        <label class="field">
            <span>Harga modal</span>
            <input type="number" name="cost_price" min="0" step="100" value="{{ old('cost_price', $product->cost_price ?? 0) }}" required>
        </label>

        <label class="field">
            <span>Harga jual</span>
            <input type="number" name="selling_price" min="0" step="100" value="{{ old('selling_price', $product->selling_price ?? 0) }}" required>
        </label>

        <label class="field">
            <span>Stok</span>
            <input type="number" name="stock" min="0" value="{{ old('stock', $product->stock ?? 0) }}" required>
        </label>

        <label class="field">
            <span>Stok minimum</span>
            <input type="number" name="min_stock" min="0" value="{{ old('min_stock', $product->min_stock ?? 5) }}" required>
        </label>

        <label class="check-field">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))>
            <span>Produk aktif dan tampil di kasir</span>
        </label>
    </div>

    <div class="form-actions">
        <a class="btn btn-secondary" href="{{ route('products.index') }}">Batal</a>
        <button class="btn btn-primary" type="submit">{{ $isEdit ? 'Simpan Perubahan' : 'Tambah Produk' }}</button>
    </div>
</form>
