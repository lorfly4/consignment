@extends('layouts.app')
@section('title', $account->exists?'Edit pengguna':'Tambah pengguna')
@section('crumb', 'Pengguna')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KONTROL AKSES</div><h1>{{ $account->exists?'Edit pengguna':'Tambah pengguna' }}</h1><p>Atur identitas akun dan role akses aplikasi.</p></div><a href="{{ route('users.index') }}" class="button button-soft">← Kembali</a></div>
<form method="POST" action="{{ $account->exists?route('users.update',$account):route('users.store') }}" class="panel form-panel">
    @csrf @if($account->exists) @method('PUT') @endif
    <div class="form-section"><div class="form-section-head"><span class="section-number">01</span><div><h2>Informasi akun</h2><p>Gunakan email aktif milik anggota tim.</p></div></div><div class="form-grid">
        <label>Nama lengkap <span class="required">*</span><input name="name" value="{{ old('name',$account->name) }}" required></label>
        <label>Email <span class="required">*</span><input type="email" name="email" value="{{ old('email',$account->email) }}" required></label>
        <label>Role akses <span class="required">*</span><select name="role" required>@foreach($roles as $role)<option value="{{ $role }}" @selected(old('role',$account->role?:'kasir')===$role)>{{ ['admin'=>'Admin','purchasing'=>'Purchasing','gudang'=>'Gudang','kasir'=>'Kasir / Sales','finance'=>'Finance','manager'=>'Manager'][$role] }}</option>@endforeach</select></label>
        <label>Status akun <span class="required">*</span><span class="check-label form-checkbox"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$account->exists?$account->is_active:true))> Aktif dan dapat masuk</span></label>
        <label>Kata sandi {{ $account->exists?'(opsional)':'*' }}<input type="password" name="password" {{ $account->exists?'':'required' }} autocomplete="new-password" minlength="12" placeholder="{{ $account->exists?'Kosongkan jika tidak diubah':'Minimal 12 karakter' }}"><small class="field-help">Gunakan minimal 12 karakter. Kata sandi diproses dengan hashing Laravel.</small></label>
        <label>Konfirmasi kata sandi<input type="password" name="password_confirmation" {{ $account->exists?'':'required' }} autocomplete="new-password"></label>
    </div></div>
    <div class="form-actions"><a class="button button-soft" href="{{ route('users.index') }}">Batal</a><button type="submit" class="button button-primary">Simpan pengguna <span>→</span></button></div>
</form>
@endsection
