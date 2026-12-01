@extends('layouts.app')
@section('title', 'Buat penerimaan')
@section('crumb', 'Penerimaan')
@section('content')
<div class="page-heading"><div><div class="eyebrow">TRANSAKSI BARANG MASUK</div><h1>Penerimaan baru</h1><p>Dokumen masuk akan menunggu approval sebelum stok bertambah.</p></div><a href="{{ route('receipts.index') }}" class="button button-soft">← Kembali</a></div>
<form method="POST" action="{{ route('receipts.store') }}" class="panel form-panel" data-line-form>@csrf
    <div class="form-section"><div class="form-section-head"><span class="section-number">01</span><div><h2>Detail penerimaan</h2><p>Masukkan supplier, lokasi, dan tanggal barang diterima.</p></div></div><div class="form-grid">
        <label>Supplier <span class="required">*</span><select name="supplier_id" required data-filter-products><option value="">Pilih supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select></label>
        <label>Lokasi penerimaan <span class="required">*</span><select name="location_id" required><option value="">Pilih lokasi</option>@foreach($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach</select></label>
        <label>Tanggal diterima <span class="required">*</span><input type="date" name="received_on" value="{{ old('received_on',now()->toDateString()) }}" required></label>
        <label>Catatan<textarea name="notes" rows="2" placeholder="Catatan pemeriksaan, bila ada"></textarea></label>
    </div></div>
    <div class="form-section"><div class="form-section-head"><span class="section-number">02</span><div><h2>Barang diterima</h2><p>Barang rusak tetap tercatat, tetapi tidak menambah stok tersedia.</p></div></div>
        <div class="line-items" data-lines><div class="line-header"><span>BARANG</span><span>QTY</span><span>KONDISI</span><span>HARGA DASAR (RP)</span><span></span></div>
            <div class="line-row" data-line><select name="items[0][product_id]" required data-product-select><option value="">Pilih barang</option>@foreach($products as $product)<option value="{{ $product->id }}" data-supplier="{{ $product->supplier_id }}">{{ $product->name }} · {{ $product->sku }}</option>@endforeach</select><input name="items[0][quantity]" type="number" min="1" value="1" required aria-label="Jumlah"><select name="items[0][condition]"><option value="good">Baik</option><option value="damaged">Rusak</option></select><input name="items[0][unit_cost]" type="number" min="0" placeholder="0" aria-label="Harga dasar"><button type="button" class="remove-line" data-remove-line aria-label="Hapus baris">×</button></div>
        </div><button type="button" class="button button-soft button-add-line" data-add-line>＋ Tambah barang</button>
    </div>
    <template data-line-template><div class="line-row" data-line><select name="items[__INDEX__][product_id]" required data-product-select><option value="">Pilih barang</option>@foreach($products as $product)<option value="{{ $product->id }}" data-supplier="{{ $product->supplier_id }}">{{ $product->name }} · {{ $product->sku }}</option>@endforeach</select><input name="items[__INDEX__][quantity]" type="number" min="1" value="1" required aria-label="Jumlah"><select name="items[__INDEX__][condition]"><option value="good">Baik</option><option value="damaged">Rusak</option></select><input name="items[__INDEX__][unit_cost]" type="number" min="0" placeholder="0" aria-label="Harga dasar"><button type="button" class="remove-line" data-remove-line aria-label="Hapus baris">×</button></div></template>
    <div class="form-actions"><a class="button button-soft" href="{{ route('receipts.index') }}">Batal</a><button type="submit" class="button button-primary">Simpan & kirim approval <span>→</span></button></div>
</form>
@endsection
