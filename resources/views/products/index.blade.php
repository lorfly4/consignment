@extends('layouts.app')
@section('title', 'Barang')
@section('crumb', 'Barang')
@section('content')
<div class="page-heading"><div><div class="eyebrow">KATALOG PRODUK</div><h1>Barang konsinyasi</h1><p>Kelola katalog, harga jual, dan kepemilikan supplier.</p></div><a class="button button-primary" href="{{ route('products.create') }}">＋ Tambah barang</a></div>
<section class="panel list-panel">
    <div class="list-toolbar"><form method="GET" class="search-form"><span>⌕</span><input name="q" value="{{ request('q') }}" placeholder="Cari nama, SKU, barcode..."><button type="submit">Cari</button></form><div class="toolbar-count">{{ $products->total() }} barang</div></div>
    <div class="table-wrap"><table><thead><tr><th>NAMA BARANG</th><th>SKU / BARCODE</th><th>SUPPLIER</th><th>HARGA JUAL</th><th>STOK</th><th>KOMISI</th><th></th></tr></thead><tbody>
    @forelse($products as $product)<tr><td><div class="table-product"><span class="product-thumb">{{ strtoupper(substr($product->name,0,1)) }}</span><span><b>{{ $product->name }}</b><small>{{ $product->category }} · {{ $product->unit }}</small></span></div></td><td><b class="doc-number">{{ $product->sku }}</b><small class="cell-sub">{{ $product->barcode ?: 'Tanpa barcode' }}</small></td><td>{{ $product->supplier->name }}</td><td><b>Rp {{ number_format($product->selling_price,0,',','.') }}</b></td><td>{{ $product->inventories->sum('quantity') }} {{ $product->unit }}</td><td>{{ $product->commission_type === 'inherit' ? 'Ikuti supplier' : ($product->commission_type === 'percent' ? number_format($product->commission_value/100,2,',','.') .'%' : 'Rp '.number_format($product->commission_value,0,',','.')) }}</td><td><a class="icon-button row-action" href="{{ route('products.edit',$product) }}" aria-label="Edit {{ $product->name }}">•••</a></td></tr>
    @empty<tr><td colspan="7"><div class="empty-state"><span>◇</span><b>Barang belum tersedia</b><p>Tambahkan katalog barang sebelum memproses penerimaan.</p><a class="button button-primary" href="{{ route('products.create') }}">Tambah barang pertama</a></div></td></tr>@endforelse
    </tbody></table></div><div class="pagination-wrap">{{ $products->links() }}</div>
</section>
@endsection
