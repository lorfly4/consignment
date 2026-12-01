@extends('layouts.app')
@section('title', 'Buat settlement')
@section('crumb', 'Settlement')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KEUANGAN SUPPLIER</div><h1>Buat settlement</h1><p>Hitung otomatis penjualan belum diselesaikan dalam periode pilihan.</p></div><a href="{{ route('settlements.index') }}" class="button button-soft">← Kembali</a></div>
<form method="POST" action="{{ route('settlements.store') }}" class="panel form-panel">@csrf
    <div class="form-section"><div class="form-section-head"><span class="section-number">01</span><div><h2>Supplier & periode</h2><p>Settlement mencakup transaksi selesai dan retur supplier yang telah disetujui.</p></div></div><div class="form-grid">
        <label>Supplier <span class="required">*</span><select name="supplier_id" required><option value="">Pilih supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }} · {{ $supplier->code }}</option>@endforeach</select></label>
        <label>Mulai periode <span class="required">*</span><input type="date" name="period_start" value="{{ now()->startOfMonth()->toDateString() }}" required></label>
        <label>Akhir periode <span class="required">*</span><input type="date" name="period_end" value="{{ now()->toDateString() }}" required></label>
    </div></div>
    <div class="info-banner"><span>i</span><div><b>Settlement menunggu approval</b><p>Nilai dihitung dengan rumus penjualan bersih dikurangi komisi toko dan retur supplier. Pembayaran hanya dapat dicatat setelah settlement disetujui.</p></div></div>
    <div class="form-actions"><a class="button button-soft" href="{{ route('settlements.index') }}">Batal</a><button type="submit" class="button button-primary">Hitung & buat settlement <span>→</span></button></div>
</form>
@endsection
