@extends('layouts.app')
@section('title', 'Catat penjualan')
@section('crumb', 'Penjualan')
@section('content')
<div class="page-heading"><div><div class="eyebrow">TRANSAKSI KASIR</div><h1>Penjualan baru</h1><p>Stok akan berkurang otomatis setelah transaksi berhasil diproses.</p></div><a href="{{ route('sales.index') }}" class="button button-soft">← Kembali</a></div>
<form method="POST" action="{{ route('sales.store') }}" class="panel form-panel" data-line-form data-sale-form>@csrf
    <div class="form-section"><div class="form-section-head"><span class="section-number">01</span><div><h2>Informasi transaksi</h2><p>Transaksi tercatat menggunakan waktu dan lokasi yang dipilih.</p></div></div><div class="form-grid">
        <label>Lokasi penjualan <span class="required">*</span><select name="location_id" required><option value="">Pilih lokasi</option>@foreach($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach</select></label>
        <label>Tanggal & waktu <span class="required">*</span><input type="datetime-local" name="sold_at" value="{{ now()->format('Y-m-d\TH:i') }}" required></label>
    </div></div>
    <div class="form-section"><div class="form-section-head"><span class="section-number">02</span><div><h2>Barang terjual</h2><p>Komisi dan hak supplier dihitung otomatis berdasarkan aturan barang.</p></div></div>
        <div class="barcode-tools"><input type="text" data-barcode-input placeholder="Scan atau ketik barcode barang"><button type="button" class="button button-soft button-small" data-scan-barcode>▣ Scan kamera</button></div>
        <div class="line-items" data-lines><div class="line-header sale-line-header"><span>BARANG</span><span>QTY</span><span>HARGA / UNIT</span><span>SUBTOTAL</span><span></span></div>
            <div class="line-row sale-line-row" data-line><select name="items[0][product_id]" required data-product-select><option value="">Pilih barang</option>@foreach($products as $product)<option value="{{ $product->id }}" data-price="{{ $product->selling_price }}" data-barcode="{{ $product->barcode }}">{{ $product->name }} · {{ $product->sku }} — stok {{ $product->inventories->sum('quantity') }}</option>@endforeach</select><input name="items[0][quantity]" type="number" min="1" value="1" required aria-label="Jumlah" data-quantity><span class="line-unit-price">Pilih barang</span><span class="line-subtotal">—</span><button type="button" class="remove-line" data-remove-line aria-label="Hapus baris">×</button></div>
        </div><button type="button" class="button button-soft button-add-line" data-add-line>＋ Tambah barang</button>
        <div class="sale-total-box"><div><span>Estimasi total penjualan</span><b data-sale-total>Rp 0</b></div><small>Nilai akhir dan komisi dikalkulasi ulang oleh server saat transaksi disimpan.</small></div>
    </div>
    <template data-line-template><div class="line-row sale-line-row" data-line><select name="items[__INDEX__][product_id]" required data-product-select><option value="">Pilih barang</option>@foreach($products as $product)<option value="{{ $product->id }}" data-price="{{ $product->selling_price }}" data-barcode="{{ $product->barcode }}">{{ $product->name }} · {{ $product->sku }} — stok {{ $product->inventories->sum('quantity') }}</option>@endforeach</select><input name="items[__INDEX__][quantity]" type="number" min="1" value="1" required aria-label="Jumlah" data-quantity><span class="line-unit-price">Pilih barang</span><span class="line-subtotal">—</span><button type="button" class="remove-line" data-remove-line aria-label="Hapus baris">×</button></div></template>
    <div class="form-actions"><a class="button button-soft" href="{{ route('sales.index') }}">Batal</a><button type="submit" class="button button-primary">Proses penjualan <span>→</span></button></div>
</form>
@endsection
