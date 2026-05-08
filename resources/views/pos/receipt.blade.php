@extends('layouts.app')

@section('title', 'Struk ' . $sale->invoice_number)

@section('content')
@php
    $rupiah = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
    $paymentLabels = [
        'cash' => 'Tunai',
        'qris' => 'QRIS',
        'debit' => 'Debit',
        'credit' => 'Kartu kredit',
        'transfer' => 'Transfer',
    ];
@endphp

<div class="page-header no-print">
    <div>
        <span class="eyebrow">Transaksi selesai</span>
        <h1>{{ $sale->invoice_number }}</h1>
    </div>
    <div class="button-row">
        <a class="btn btn-secondary" href="{{ route('pos.index') }}">Transaksi Baru</a>
        <button class="btn btn-primary" type="button" onclick="window.print()">Cetak Struk</button>
    </div>
</div>

<section class="receipt">
    <div class="receipt-head">
        <strong>{{ config('app.name') }}</strong>
        <span>Jl. Minimarket No. 1</span>
        <span>{{ $sale->sold_at->format('d M Y H:i') }}</span>
    </div>

    <div class="receipt-meta">
        <div><span>Invoice</span><strong>{{ $sale->invoice_number }}</strong></div>
        <div><span>Kasir</span><strong>{{ $sale->cashier_name }}</strong></div>
        <div><span>Pelanggan</span><strong>{{ $sale->customer?->name ?? 'Umum' }}</strong></div>
    </div>

    <table class="receipt-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td>
                        <strong>{{ $item->product_name }}</strong>
                        <small>
                            {{ $item->product_sku }} x {{ $rupiah($item->unit_price) }}
                            @if ($item->stock_after !== null)
                                / stok sisa {{ $item->stock_after }} {{ $item->product?->unit ?? 'pcs' }}
                            @endif
                        </small>
                    </td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ $rupiah($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="receipt-summary">
        <div><span>Subtotal</span><strong>{{ $rupiah($sale->subtotal) }}</strong></div>
        <div><span>Diskon</span><strong>{{ $rupiah($sale->discount) }}</strong></div>
        <div><span>Pajak</span><strong>{{ $rupiah($sale->tax) }}</strong></div>
        <div class="grand"><span>Total</span><strong>{{ $rupiah($sale->grand_total) }}</strong></div>
        <div><span>Bayar ({{ $paymentLabels[$sale->payment_method] ?? $sale->payment_method }})</span><strong>{{ $rupiah($sale->paid_amount) }}</strong></div>
        <div><span>Kembalian</span><strong>{{ $rupiah($sale->change_amount) }}</strong></div>
    </div>

    @if ($sale->notes)
        <p class="receipt-note">{{ $sale->notes }}</p>
    @endif

    <p class="receipt-footer">Terima kasih atas kunjungan Anda.</p>
</section>
@endsection
