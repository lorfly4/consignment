@extends('layouts.app')
@section('title', 'Buat stock opname')
@section('crumb', 'Stock opname')
@section('content')
<div class="page-heading"><div><div class="eyebrow">REKONSILIASI PERSEDIAAN</div><h1>Hitung stok fisik</h1><p>Masukkan jumlah hasil hitung. Perubahan saldo menunggu persetujuan.</p></div><a href="{{ route('opnames.index') }}" class="button button-soft">← Kembali</a></div>
<form method="POST" action="{{ route('opnames.store') }}" class="panel form-panel" data-line-form data-opname-form>@csrf
    <div class="form-section"><div class="form-section-head"><span class="section-number">01</span><div><h2>Detail penghitungan</h2><p>Catat lokasi dan alasan penghitungan fisik.</p></div></div><div class="form-grid">
        <label>Lokasi <span class="required">*</span><select name="location_id" required><option value="">Pilih lokasi</option>@foreach($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach</select></label>
        <label>Tanggal hitung <span class="required">*</span><input type="date" name="counted_on" value="{{ now()->toDateString() }}" required></label>
        <label class="span-two">Catatan / alasan selisih <span class="required">*</span><textarea name="reason" minlength="4" rows="2" placeholder="Contoh: Penghitungan rutin bulanan" required></textarea></label>
    </div></div>
    <div class="form-section"><div class="form-section-head"><span class="section-number">02</span><div><h2>Hasil penghitungan</h2><p>Stok sistem ditampilkan sebagai referensi. Hasil hitung wajib diisi.</p></div></div>
        <div class="line-items" data-lines><div class="line-header opname-line-header"><span>BARANG</span><span>STOK SISTEM</span><span>HASIL HITUNG</span><span>SELISIH</span><span></span></div>
            <div class="line-row opname-line-row" data-line><select name="items[0][product_id]" required data-product-select data-opname-product><option value="">Pilih barang</option>@foreach($products as $product)<option value="{{ $product->id }}" data-stocks='@json($product->inventories->pluck("quantity","location_id"))'>{{ $product->name }} · {{ $product->sku }}</option>@endforeach</select><span class="system-stock">Pilih barang</span><input name="items[0][system_quantity]" type="hidden" data-system-quantity><input name="items[0][counted_quantity]" type="number" min="0" placeholder="0" required aria-label="Hasil hitung" data-counted-quantity><span class="variance-value">—</span><button type="button" class="remove-line" data-remove-line aria-label="Hapus baris">×</button></div>
        </div><button type="button" class="button button-soft button-add-line" data-add-line>＋ Tambah barang</button>
    </div>
    <template data-line-template><div class="line-row opname-line-row" data-line><select name="items[__INDEX__][product_id]" required data-product-select data-opname-product><option value="">Pilih barang</option>@foreach($products as $product)<option value="{{ $product->id }}" data-stocks='@json($product->inventories->pluck("quantity","location_id"))'>{{ $product->name }} · {{ $product->sku }}</option>@endforeach</select><span class="system-stock">Pilih barang</span><input name="items[__INDEX__][system_quantity]" type="hidden" data-system-quantity><input name="items[__INDEX__][counted_quantity]" type="number" min="0" placeholder="0" required aria-label="Hasil hitung" data-counted-quantity><span class="variance-value">—</span><button type="button" class="remove-line" data-remove-line aria-label="Hapus baris">×</button></div></template>
    <div class="form-actions"><a class="button button-soft" href="{{ route('opnames.index') }}">Batal</a><button type="submit" class="button button-primary">Simpan & kirim approval <span>→</span></button></div>
</form>
@endsection
