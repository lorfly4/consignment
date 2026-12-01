@extends('layouts.app')
@section('title', $supplier->exists ? 'Edit supplier' : 'Tambah supplier')
@section('crumb', 'Supplier')
@section('content')
<div class="page-heading"><div><div class="eyebrow">DATA MITRA</div><h1>{{ $supplier->exists ? 'Edit supplier' : 'Tambah supplier' }}</h1><p>Informasi mitra dan ketentuan bagi hasil.</p></div><a href="{{ route('suppliers.index') }}" class="button button-soft">← Kembali</a></div>
<form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="panel form-panel">
    @csrf @if($supplier->exists) @method('PUT') @endif
    <div class="form-section"><div class="form-section-head"><span class="section-number">01</span><div><h2>Informasi supplier</h2><p>Data identitas dan kontak utama.</p></div></div><div class="form-grid">
        <label>Kode supplier <span class="optional">(otomatis jika kosong)</span><input name="code" value="{{ old('code', $supplier->code) }}" placeholder="SUP-0001"></label>
        <label>Nama supplier <span class="required">*</span><input name="name" value="{{ old('name', $supplier->name) }}" placeholder="Contoh: PT Sumber Berkah" required></label>
        <label>Nama narahubung<input name="contact_name" value="{{ old('contact_name', $supplier->contact_name) }}" placeholder="Nama PIC"></label>
        <label>Nomor telepon<input name="phone" value="{{ old('phone', $supplier->phone) }}" placeholder="+62 812 3456 7890"></label>
        <label>Email<input type="email" name="email" value="{{ old('email', $supplier->email) }}" placeholder="supplier@email.com"></label>
        <label class="span-two">Alamat<textarea name="address" rows="3" placeholder="Alamat lengkap supplier">{{ old('address', $supplier->address) }}</textarea></label>
    </div></div>
    <div class="form-section"><div class="form-section-head"><span class="section-number">02</span><div><h2>Ketentuan konsinyasi</h2><p>Atur skema komisi default untuk barang supplier.</p></div></div><div class="form-grid">
        <label>Jenis komisi<select name="commission_type"><option value="percent" @selected(old('commission_type', $supplier->commission_type ?: 'percent') === 'percent')>Persentase dari harga jual</option><option value="fixed" @selected(old('commission_type', $supplier->commission_type) === 'fixed')>Nominal tetap per unit</option></select></label>
        <label>Nilai komisi <span class="required">*</span><div class="input-suffix"><input type="number" min="0" name="commission_value" value="{{ old('commission_value', $supplier->commission_value ?? 2000) }}" required><span data-commission-suffix>% / 100 bps</span></div><small class="field-help">Persentase diinput dalam basis poin: 2000 = 20%. Komisi barang dapat menggantikan nilai ini.</small></label>
        <label>Nama bank<input name="bank_name" value="{{ old('bank_name', $supplier->bank_name) }}" placeholder="Nama bank"></label>
        <label>Nomor rekening<input name="bank_account" value="{{ old('bank_account', $supplier->bank_account) }}" placeholder="Nomor rekening"></label>
        <label class="check-label form-checkbox"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier->exists ? $supplier->is_active : true))> Supplier aktif</label>
    </div></div>
    <div class="form-actions"><a class="button button-soft" href="{{ route('suppliers.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan supplier <span>→</span></button></div>
</form>
@endsection
