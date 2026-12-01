@extends('layouts.app')
@section('title', $location->exists?'Edit lokasi':'Tambah lokasi')
@section('crumb', 'Lokasi')
@section('content')
<div class="page-heading"><div><div class="eyebrow">MASTER LOKASI</div><h1>{{ $location->exists?'Edit lokasi':'Tambah lokasi' }}</h1><p>Lokasi nonaktif tidak dapat dipakai untuk transaksi baru.</p></div><a href="{{ route('locations.index') }}" class="button button-soft">← Kembali</a></div>
<form method="POST" action="{{ $location->exists?route('locations.update',$location):route('locations.store') }}" class="panel form-panel">
    @csrf @if($location->exists) @method('PUT') @endif
    <div class="form-section"><div class="form-section-head"><span class="section-number">01</span><div><h2>Informasi lokasi</h2><p>Gunakan kode unik untuk setiap lokasi.</p></div></div><div class="form-grid">
        <label>Kode lokasi <span class="required">*</span><input name="code" value="{{ old('code',$location->code) }}" placeholder="TOKO-02" required></label>
        <label>Nama lokasi <span class="required">*</span><input name="name" value="{{ old('name',$location->name) }}" placeholder="Gudang Selatan" required></label>
        <label class="check-label form-checkbox"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$location->exists?$location->is_active:true))> Lokasi aktif</label>
    </div></div>
    <div class="form-actions"><a class="button button-soft" href="{{ route('locations.index') }}">Batal</a><button type="submit" class="button button-primary">Simpan lokasi <span>→</span></button></div>
</form>
@endsection
