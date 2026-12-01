@extends('layouts.app')
@section('title', 'Catat retur')
@section('crumb', 'Retur')
@section('content')
<div class="page-heading"><div><div class="eyebrow">RETUR BARANG</div><h1>Catat retur</h1><p>Dokumen retur wajib memiliki alasan dan persetujuan.</p></div><a href="{{ route('returns.index') }}" class="button button-soft">← Kembali</a></div>
<form method="POST" action="{{ route('returns.store') }}" class="panel form-panel" data-line-form>@csrf
    <div class="form-section"><div class="form-section-head"><span class="section-number">01</span><div><h2>Detail retur</h2><p>Pilih jenis alur retur dan pihak supplier terkait.</p></div></div><div class="form-grid">
        <label>Jenis retur <span class="required">*</span><select name="type"><option value="customer_to_store">Retur pelanggan ke toko</option><option value="supplier_return">Retur toko ke supplier</option></select></label>
        <label>Supplier <span class="required">*</span><select name="supplier_id" required data-filter-products><option value="">Pilih supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select></label>
        <label>Lokasi <span class="required">*</span><select name="location_id" required><option value="">Pilih lokasi</option>@foreach($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach</select></label>
        <label class="span-two">Alasan retur <span class="required">*</span><textarea name="reason" rows="3" minlength="4" placeholder="Jelaskan alasan retur, nomor bukti atau catatan pemeriksaan" required></textarea></label>
    </div></div>
    <div class="form-section"><div class="form-section-head"><span class="section-number">02</span><div><h2>Barang retur</h2><p>Barang baik akan disesuaikan ke stok saat dokumen disetujui.</p></div></div>
        <div class="line-items" data-lines><div class="line-header"><span>BARANG</span><span>QTY</span><span>KONDISI</span><span></span><span></span></div>
            <div class="line-row return-line-row" data-line><select name="items[0][product_id]" required data-product-select><option value="">Pilih barang</option>@foreach($products as $product)<option value="{{ $product->id }}" data-supplier="{{ $product->supplier_id }}">{{ $product->name }} · {{ $product->sku }}</option>@endforeach</select><input name="items[0][quantity]" type="number" min="1" value="1" required aria-label="Jumlah"><select name="items[0][condition]"><option value="good">Baik</option><option value="damaged">Rusak</option></select><span></span><button type="button" class="remove-line" data-remove-line aria-label="Hapus baris">×</button></div>
        </div><button type="button" class="button button-soft button-add-line" data-add-line>＋ Tambah barang</button>
    </div>
    <template data-line-template><div class="line-row return-line-row" data-line><select name="items[__INDEX__][product_id]" required data-product-select><option value="">Pilih barang</option>@foreach($products as $product)<option value="{{ $product->id }}" data-supplier="{{ $product->supplier_id }}">{{ $product->name }} · {{ $product->sku }}</option>@endforeach</select><input name="items[__INDEX__][quantity]" type="number" min="1" value="1" required aria-label="Jumlah"><select name="items[__INDEX__][condition]"><option value="good">Baik</option><option value="damaged">Rusak</option></select><span></span><button type="button" class="remove-line" data-remove-line aria-label="Hapus baris">×</button></div></template>
    <div class="form-actions"><a class="button button-soft" href="{{ route('returns.index') }}">Batal</a><button type="submit" class="button button-primary">Simpan & kirim approval <span>→</span></button></div>
</form>
@endsection
