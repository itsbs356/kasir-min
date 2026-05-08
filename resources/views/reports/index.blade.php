@extends('layouts.app')

@section('title', 'Laporan Penjualan')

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

<div class="page-header">
    <div>
        <span class="eyebrow">Analitik</span>
        <h1>Laporan penjualan</h1>
    </div>
    <div class="button-row">
        <a class="btn btn-primary" href="{{ route('reports.sales.whatsapp', request()->query()) }}" target="_blank" rel="noopener">
            Kirim WA Bos
        </a>
        <a class="btn btn-secondary" href="{{ route('reports.stock') }}">Laporan Stok</a>
    </div>
</div>

<form class="panel filter-bar" method="get" action="{{ route('reports.index') }}">
    <label>
        <span>Dari</span>
        <input type="date" name="from" value="{{ $from->toDateString() }}">
    </label>
    <label>
        <span>Sampai</span>
        <input type="date" name="to" value="{{ $to->toDateString() }}">
    </label>
    <button class="btn btn-secondary" type="submit">Terapkan</button>
</form>

<div class="stats-grid">
    <article class="stat-card accent-teal">
        <span>Omzet</span>
        <strong>{{ $rupiah($summary['revenue']) }}</strong>
        <small>{{ $summary['transactions'] }} transaksi</small>
    </article>
    <article class="stat-card accent-amber">
        <span>Rata-rata transaksi</span>
        <strong>{{ $rupiah($summary['transactions'] ? $summary['revenue'] / $summary['transactions'] : 0) }}</strong>
        <small>Nilai rata-rata struk</small>
    </article>
    <article class="stat-card accent-rose">
        <span>Diskon</span>
        <strong>{{ $rupiah($summary['discount']) }}</strong>
        <small>Total potongan</small>
    </article>
    <article class="stat-card accent-indigo">
        <span>Pajak</span>
        <strong>{{ $rupiah($summary['tax']) }}</strong>
        <small>Akumulasi PPN</small>
    </article>
</div>

<div class="content-grid two-columns">
    <section class="panel">
        <div class="panel-header">
            <div>
                <span class="eyebrow">Pembayaran</span>
                <h2>Ringkasan metode bayar</h2>
            </div>
        </div>
        <div class="rank-list">
            @forelse ($paymentBreakdown as $payment)
                <div class="rank-row">
                    <span>{{ $loop->iteration }}</span>
                    <div>
                        <strong>{{ $paymentLabels[$payment->payment_method] ?? $payment->payment_method }}</strong>
                        <small>{{ $payment->total_transactions }} transaksi</small>
                    </div>
                    <b>{{ $rupiah($payment->revenue) }}</b>
                </div>
            @empty
                <p class="empty-state">Belum ada transaksi pada periode ini.</p>
            @endforelse
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <span class="eyebrow">Produk</span>
                <h2>Terlaris periode ini</h2>
            </div>
        </div>
        <div class="rank-list">
            @forelse ($topProducts as $product)
                <div class="rank-row">
                    <span>{{ $loop->iteration }}</span>
                    <div>
                        <strong>{{ $product->product_name }}</strong>
                        <small>{{ $product->quantity }} item terjual</small>
                    </div>
                    <b>{{ $rupiah($product->revenue) }}</b>
                </div>
            @empty
                <p class="empty-state">Belum ada produk terjual pada periode ini.</p>
            @endforelse
        </div>
    </section>
</div>

<section class="panel">
    <div class="panel-header">
        <div>
            <span class="eyebrow">Riwayat</span>
            <h2>Daftar transaksi</h2>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Metode</th>
                    <th>Total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr>
                        <td>{{ $sale->invoice_number }}</td>
                        <td>{{ $sale->sold_at->format('d M Y H:i') }}</td>
                        <td>{{ $sale->customer?->name ?? 'Umum' }}</td>
                        <td>{{ $paymentLabels[$sale->payment_method] ?? $sale->payment_method }}</td>
                        <td>{{ $rupiah($sale->grand_total) }}</td>
                        <td class="actions-cell"><a class="btn btn-small btn-secondary" href="{{ route('sales.show', $sale) }}">Struk</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-cell">Tidak ada transaksi pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">
        {{ $sales->links() }}
    </div>
</section>
@endsection
