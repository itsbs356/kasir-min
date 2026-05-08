@extends('layouts.app')

@section('title', 'Kasir')

@section('content')
@php
    $productPayload = $products->map(fn ($product) => [
        'id' => $product->id,
        'name' => $product->name,
        'sku' => $product->sku,
        'barcode' => $product->barcode,
        'category_id' => $product->category_id,
        'category' => $product->category?->name,
        'unit' => $product->unit,
        'price' => (float) $product->selling_price,
        'stock' => $product->stock,
        'low_stock' => $product->isLowStock(),
    ])->values();
@endphp

<div class="page-header">
    <div>
        <span class="eyebrow">Point of sale</span>
        <h1>Kasir minimarket</h1>
    </div>
    <span class="badge badge-success">{{ $products->count() }} produk aktif</span>
</div>

<div class="pos-shell">
    <section class="panel product-browser">
        <div class="product-toolbar">
            <input id="productSearch" type="search" placeholder="Scan barcode atau cari produk">
            <div class="category-tabs" id="categoryTabs">
                <button type="button" class="category-tab active" data-category-id="">Semua</button>
                @foreach ($categories as $category)
                    <button type="button" class="category-tab" data-category-id="{{ $category->id }}">
                        <span style="background: {{ $category->color }}"></span>{{ $category->name }}
                    </button>
                @endforeach
            </div>
        </div>

        <div id="productGrid" class="product-grid" aria-live="polite"></div>
    </section>

    <aside class="panel cart-panel">
        <div class="panel-header">
            <div>
                <span class="eyebrow">Keranjang</span>
                <h2>Transaksi aktif</h2>
            </div>
            <button id="clearCart" class="btn btn-small btn-ghost" type="button">Kosongkan</button>
        </div>

        <form method="post" action="{{ route('pos.store') }}" id="checkoutForm">
            @csrf
            <input type="hidden" name="cart_payload" id="cartPayload" value="[]">

            <div id="cartItems" class="cart-items">
                <p class="empty-state">Pilih produk untuk mulai transaksi.</p>
            </div>

            <div class="checkout-fields">
                <label class="field">
                    <span>Pelanggan</span>
                    <select name="customer_id">
                        <option value="">Pelanggan umum</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                                {{ $customer->name }} @if($customer->phone) - {{ $customer->phone }} @endif
                            </option>
                        @endforeach
                    </select>
                </label>

                <label class="field">
                    <span>Nama kasir</span>
                    <input type="text" name="cashier_name" value="{{ old('cashier_name', 'Kasir Utama') }}" required>
                </label>

                <div class="summary-lines">
                    <div><span>Subtotal</span><strong id="subtotalText">Rp 0</strong></div>
                    <label>
                        <span>Diskon</span>
                        <input id="discountInput" type="number" name="discount" value="{{ old('discount', 0) }}" min="0" step="100">
                    </label>
                    <label>
                        <span>PPN (%)</span>
                        <input id="taxInput" type="number" name="tax_percent" value="{{ old('tax_percent', 0) }}" min="0" max="100" step="0.1">
                    </label>
                    <div><span>Pajak</span><strong id="taxText">Rp 0</strong></div>
                    <div class="grand-total"><span>Total</span><strong id="grandTotalText">Rp 0</strong></div>
                </div>

                <label class="field">
                    <span>Metode bayar</span>
                    <select id="paymentMethod" name="payment_method" required>
                        <option value="cash" @selected(old('payment_method') === 'cash')>Tunai</option>
                        <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                        <option value="debit" @selected(old('payment_method') === 'debit')>Debit</option>
                        <option value="credit" @selected(old('payment_method') === 'credit')>Kartu kredit</option>
                        <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer</option>
                    </select>
                </label>

                <label class="field">
                    <span>Nominal bayar</span>
                    <input id="paidAmount" type="number" name="paid_amount" value="{{ old('paid_amount', 0) }}" min="0" step="100" required>
                </label>

                <div class="quick-pay">
                    <button type="button" class="btn btn-small btn-secondary" id="exactPayment">Bayar Pas</button>
                    <button type="button" class="btn btn-small btn-secondary" data-add-payment="50000">+50.000</button>
                    <button type="button" class="btn btn-small btn-secondary" data-add-payment="100000">+100.000</button>
                </div>

                <div class="change-box">
                    <span>Kembalian</span>
                    <strong id="changeText">Rp 0</strong>
                </div>

                <label class="field">
                    <span>Catatan</span>
                    <textarea name="notes" rows="2">{{ old('notes') }}</textarea>
                </label>
            </div>

            <button id="checkoutButton" class="btn btn-primary btn-checkout" type="submit" disabled>Simpan Transaksi</button>
        </form>
    </aside>
</div>

<script type="application/json" id="productData">{!! $productPayload->toJson(JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
@endsection

@push('scripts')
    <script src="{{ asset('js/pos.js') }}" defer></script>
@endpush
