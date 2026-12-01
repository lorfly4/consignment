@extends('layouts.app')
@section('title', 'Lokasi')
@section('crumb', 'Lokasi')
@section('content')
<div class="page-heading"><div><div class="eyebrow">MASTER LOKASI</div><h1>Lokasi & gudang</h1><p>Kelola titik penyimpanan dan penjualan barang konsinyasi.</p></div><a class="button button-primary" href="{{ route('locations.create') }}">＋ Tambah lokasi</a></div>
<section class="panel list-panel"><div class="list-toolbar"><div class="toolbar-count">{{ $locations->total() }} lokasi</div></div><div class="table-wrap"><table><thead><tr><th>KODE LOKASI</th><th>NAMA LOKASI</th><th>BARIS SALDO STOK</th><th>STATUS</th><th></th></tr></thead><tbody>
@forelse($locations as $location)<tr><td><b class="doc-number">{{ $location->code }}</b></td><td><b>{{ $location->name }}</b></td><td>{{ $location->inventories_count }} barang tercatat</td><td><span class="status {{ $location->is_active?'status-green':'status-gray' }}"><i></i>{{ $location->is_active?'Aktif':'Nonaktif' }}</span></td><td><a class="icon-button row-action" href="{{ route('locations.edit',$location) }}" aria-label="Edit {{ $location->name }}">•••</a></td></tr>
@empty<tr><td colspan="5"><div class="empty-state"><span>⌖</span><b>Belum ada lokasi</b><p>Tambahkan lokasi untuk menerima dan memproses stok.</p></div></td></tr>@endforelse
</tbody></table></div><div class="pagination-wrap">{{ $locations->links() }}</div></section>
@endsection
