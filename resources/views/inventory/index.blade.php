@extends('layouts.app')
@section('title', 'Persediaan')
@section('crumb', 'Persediaan')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KONTROL STOK</div><h1>Persediaan</h1><p>Saldo stok diperbarui hanya melalui dokumen transaksi yang disetujui.</p></div><a class="button button-soft" href="{{ route('inventory.movements') }}">↗ Riwayat mutasi</a></div>
<div class="info-banner"><span>i</span><div><b>Saldo stok terlindungi</b><p>Stok tidak dapat diubah langsung. Buat penerimaan, penjualan, atau retur untuk mencatat setiap perubahan.</p></div></div>
<section class="panel list-panel"><div class="list-toolbar"><form method="GET" class="search-form"><span>⌕</span><input name="q" value="{{ request('q') }}" placeholder="Cari nama atau SKU barang..."><select name="location"><option value="">Semua lokasi</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected(request('location')==$location->id)>{{ $location->name }}</option>@endforeach</select><button type="submit">Filter</button></form><div class="toolbar-count">{{ $inventory->total() }} item stok</div></div>
    <div class="table-wrap"><table><thead><tr><th>BARANG</th><th>SUPPLIER</th><th>LOKASI</th><th>STOK TERSEDIA</th><th>HARGA JUAL</th><th>STATUS</th></tr></thead><tbody>
    @forelse($inventory as $row)<tr><td><div class="table-product"><span class="product-thumb">{{ strtoupper(substr($row->product->name,0,1)) }}</span><span><b>{{ $row->product->name }}</b><small>{{ $row->product->sku }} · {{ $row->product->unit }}</small></span></div></td><td>{{ $row->product->supplier->name }}</td><td>{{ $row->location->name }}</td><td><b>{{ number_format($row->quantity,0,',','.') }} {{ $row->product->unit }}</b></td><td>Rp {{ number_format($row->product->selling_price,0,',','.') }}</td><td><span class="status {{ $row->quantity < 4 ? 'status-red' : ($row->quantity < 10 ? 'status-amber' : 'status-green') }}"><i></i>{{ $row->quantity < 4 ? 'Kritis' : ($row->quantity < 10 ? 'Menipis' : 'Tersedia') }}</span></td></tr>
    @empty<tr><td colspan="6"><div class="empty-state"><span>▦</span><b>Belum ada saldo stok</b><p>Stok akan tercatat setelah penerimaan barang disetujui.</p></div></td></tr>@endforelse
    </tbody></table></div><div class="pagination-wrap">{{ $inventory->links() }}</div>
</section>
@endsection
