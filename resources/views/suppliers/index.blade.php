@extends('layouts.app')
@section('title', 'Supplier')
@section('crumb', 'Supplier')
@section('content')
<div class="page-heading"><div><div class="eyebrow">DATA MITRA</div><h1>Supplier</h1><p>Kelola partner dan aturan komisi konsinyasi.</p></div><a class="button button-primary" href="{{ route('suppliers.create') }}">＋ Tambah supplier</a></div>
<section class="panel list-panel">
    <div class="list-toolbar"><form method="GET" class="search-form"><span>⌕</span><input name="q" value="{{ request('q') }}" placeholder="Cari nama atau kode supplier..."><button type="submit">Cari</button></form><div class="toolbar-count">{{ $suppliers->total() }} supplier</div></div>
    <div class="table-wrap"><table><thead><tr><th>SUPPLIER</th><th>KONTAK</th><th>BARANG</th><th>SKEMA KOMISI</th><th>STATUS</th><th></th></tr></thead><tbody>
    @forelse($suppliers as $supplier)<tr><td><div class="table-product"><span class="supplier-avatar avatar-tone-{{ $loop->index % 5 }}">{{ strtoupper(substr($supplier->name,0,1)) }}</span><span><b>{{ $supplier->name }}</b><small>{{ $supplier->code }}</small></span></div></td><td><b>{{ $supplier->contact_name ?: '—' }}</b><small class="cell-sub">{{ $supplier->phone ?: $supplier->email ?: 'Belum ada kontak' }}</small></td><td>{{ $supplier->products_count }} barang</td><td>{{ $supplier->commission_type === 'percent' ? $supplier->commission_value / 100 .'%' : 'Rp '.number_format($supplier->commission_value,0,',','.') }} <small class="cell-sub">{{ $supplier->commission_type === 'percent' ? 'dari penjualan' : 'per unit' }}</small></td><td><span class="status {{ $supplier->is_active ? 'status-green' : 'status-gray' }}"><i></i>{{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td><a class="icon-button row-action" href="{{ route('suppliers.edit', $supplier) }}" aria-label="Edit {{ $supplier->name }}">•••</a></td></tr>
    @empty<tr><td colspan="6"><div class="empty-state"><span>♧</span><b>Supplier belum tersedia</b><p>Tambahkan supplier untuk mulai mengelola barang konsinyasi.</p><a class="button button-primary" href="{{ route('suppliers.create') }}">Tambah supplier pertama</a></div></td></tr>@endforelse
    </tbody></table></div>
    <div class="pagination-wrap">{{ $suppliers->links() }}</div>
</section>
@endsection
