@extends('layouts.app')
@section('title', $product->exists ? 'Edit barang' : 'Tambah barang')
@section('crumb', 'Barang')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KATALOG PRODUK</div><h1>{{ $product->exists ? 'Edit barang' : 'Tambah barang' }}</h1><p>Atur detail katalog dan aturan komisi barang.</p></div><a href="{{ route('products.index') }}" class="button button-soft">← Kembali</a></div>
<form method="POST" action="{{ $product->exists ? route('products.update',$product) : route('products.store') }}" class="panel form-panel">
    @csrf @if($product->exists) @method('PUT') @endif
    <div class="form-section"><div class="form-section-head"><span class="section-number">01</span><div><h2>Informasi barang</h2><p>Identitas dan harga produk titipan.</p></div></div><div class="form-grid">
        <label>Nama barang <span class="required">*</span><input name="name" value="{{ old('name',$product->name) }}" placeholder="Contoh: Kopi Arabika 250g" required></label>
        <label>Supplier pemilik <span class="required">*</span><select name="supplier_id" required><option value="">Pilih supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected(old('supplier_id',$product->supplier_id)==$supplier->id)>{{ $supplier->name }}</option>@endforeach</select></label>
        <label>SKU <span class="required">*</span><input name="sku" value="{{ old('sku',$product->sku) }}" placeholder="KOP-250-001" required></label>
        <label>Barcode <input name="barcode" value="{{ old('barcode',$product->barcode) }}" placeholder="Opsional"></label>
        <label>Kategori<input name="category" value="{{ old('category',$product->category ?: 'Umum') }}" placeholder="Makanan & minuman" required></label>
        <label>Satuan<input name="unit" value="{{ old('unit',$product->unit ?: 'pcs') }}" placeholder="pcs, box, kg" required></label>
        <label>Harga jual (Rp) <span class="required">*</span><input type="number" name="selling_price" min="1" value="{{ old('selling_price',$product->selling_price) }}" placeholder="45000" required></label>
        <label>Aturan komisi <span class="required">*</span><select name="commission_type"><option value="inherit" @selected(old('commission_type',$product->commission_type ?: 'inherit')==='inherit')>Ikuti aturan supplier</option><option value="percent" @selected(old('commission_type',$product->commission_type)==='percent')>Persentase khusus barang</option><option value="fixed" @selected(old('commission_type',$product->commission_type)==='fixed')>Nominal tetap per unit</option></select></label>
        <label>Nilai komisi (bps atau rupiah)<input type="number" min="0" name="commission_value" value="{{ old('commission_value',$product->commission_value ?? 0) }}" placeholder="2000 = 20%"><small class="field-help">Untuk komisi persen, gunakan basis poin: 2000 = 20%. Diabaikan jika mengikuti supplier.</small></label>
        <label class="check-label form-checkbox"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$product->exists ? $product->is_active : true))> Barang aktif untuk transaksi</label>
    </div></div>
    <div class="form-actions"><a class="button button-soft" href="{{ route('products.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan barang <span>→</span></button></div>
</form>
@endsection
