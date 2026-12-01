@extends('layouts.app')
@section('title', 'Pengguna')
@section('crumb', 'Pengguna')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KONTROL AKSES</div><h1>Pengguna</h1><p>Kelola akun tim dan akses berbasis role.</p></div><a class="button button-primary" href="{{ route('users.create') }}">＋ Tambah pengguna</a></div>
<div class="info-banner"><span>i</span><div><b>Akses mengikuti prinsip least privilege</b><p>Pilih role sesuai tanggung jawab. Akun nonaktif tidak dapat masuk ke aplikasi.</p></div></div>
<section class="panel list-panel"><div class="list-toolbar"><div class="toolbar-count">{{ $users->total() }} akun</div></div><div class="table-wrap"><table><thead><tr><th>PENGGUNA</th><th>EMAIL</th><th>ROLE</th><th>STATUS</th><th></th></tr></thead><tbody>
@forelse($users as $account)<tr><td><div class="table-product"><span class="supplier-avatar avatar-tone-{{ $loop->index % 5 }}">{{ strtoupper(substr($account->name,0,1)) }}</span><span><b>{{ $account->name }}</b><small>{{ $account->id==auth()->id()?'Akun kamu':'Bergabung '.$account->created_at->format('d M Y') }}</small></span></div></td><td>{{ $account->email }}</td><td><span class="role-badge">{{ ['admin'=>'Admin','purchasing'=>'Purchasing','gudang'=>'Gudang','kasir'=>'Kasir / Sales','finance'=>'Finance','manager'=>'Manager'][$account->role]??ucfirst($account->role) }}</span></td><td><span class="status {{ $account->is_active?'status-green':'status-gray' }}"><i></i>{{ $account->is_active?'Aktif':'Nonaktif' }}</span></td><td><a class="icon-button row-action" href="{{ route('users.edit',$account) }}" aria-label="Edit {{ $account->name }}">•••</a></td></tr>
@empty<tr><td colspan="5"><div class="empty-state"><b>Belum ada pengguna</b><p>Tambahkan anggota tim dan berikan role sesuai kebutuhan.</p></div></td></tr>@endforelse
</tbody></table></div><div class="pagination-wrap">{{ $users->links() }}</div></section>
@endsection
