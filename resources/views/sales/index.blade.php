@extends('layouts.app')
@section('title', 'Penjualan')
@section('crumb', 'Penjualan')
@section('content')
<div class="page-heading"><div><div class="eyebrow">TRANSAKSI KASIR</div><h1>Penjualan</h1><p>Catat penjualan dan perhitungan komisi supplier secara otomatis.</p></div><a class="button button-primary" href="{{ route('sales.create') }}">＋ Catat penjualan</a></div>
<section class="panel list-panel"><div class="list-toolbar"><form method="GET" class="search-form"><span>⌕</span><input name="q" placeholder="Cari nomor transaksi..."><button type="submit">Cari</button></form><div class="toolbar-count">{{ $sales->total() }} transaksi</div></div><div class="table-wrap"><table><thead><tr><th>NO. TRANSAKSI</th><th>BARANG</th><th>LOKASI</th><th>WAKTU</th><th>TOTAL PENJUALAN</th><th>HAK SUPPLIER</th><th>STATUS</th></tr></thead><tbody>
@forelse($sales as $sale)<tr><td><b class="doc-number">{{ $sale->document_no }}</b></td><td><div class="table-product"><span class="product-thumb">{{ strtoupper(substr($sale->items->first()?->product?->name??'P',0,1)) }}</span><span><b>{{ $sale->items->first()?->product?->name??'Barang' }}</b><small>{{ $sale->items->count() }} baris · {{ $sale->items->sum('quantity') }} unit</small></span></div></td><td>{{ $sale->location->name }}</td><td>{{ $sale->sold_at->format('d M Y, H:i') }}</td><td><b>Rp {{ number_format($sale->total_amount,0,',','.') }}</b></td><td>Rp {{ number_format($sale->supplier_payable,0,',','.') }}</td><td><span class="status status-green"><i></i>Selesai</span></td></tr>
@empty<tr><td colspan="7"><div class="empty-state"><span>▤</span><b>Belum ada penjualan</b><p>Transaksi penjualan yang berhasil akan tercatat di sini.</p><a class="button button-primary" href="{{ route('sales.create') }}">Catat penjualan</a></div></td></tr>@endforelse
</tbody></table></div><div class="pagination-wrap">{{ $sales->links() }}</div></section>
@endsection
