@extends('layouts.app')
@section('title', 'Mutasi stok')
@section('crumb', 'Mutasi stok')
@section('content')
<div class="page-heading"><div><div class="eyebrow">AUDIT PERSEDIAAN</div><h1>Riwayat mutasi stok</h1><p>Ledger append-only untuk setiap penambahan dan pengurangan stok.</p></div><a href="{{ route('inventory.index') }}" class="button button-soft">← Persediaan</a></div>
<div class="info-banner"><span>i</span><div><b>Histori mutasi tidak dapat diubah</b><p>Setiap pergerakan stok terhubung ke dokumen sumber dan pengguna yang memprosesnya.</p></div></div>
<section class="panel list-panel"><div class="list-toolbar"><div class="toolbar-count">{{ $movements->total() }} mutasi tercatat</div></div><div class="table-wrap"><table><thead><tr><th>TANGGAL & WAKTU</th><th>BARANG</th><th>LOKASI</th><th>DOKUMEN</th><th>PERUBAHAN</th><th>DICATAT OLEH</th><th>ALASAN</th></tr></thead><tbody>
@forelse($movements as $movement)<tr><td>{{ $movement->created_at->format('d M Y, H:i') }}</td><td><div class="table-product"><span class="product-thumb">{{ strtoupper(substr($movement->product->name,0,1)) }}</span><span><b>{{ $movement->product->name }}</b><small>{{ $movement->product->sku }} · {{ $movement->product->supplier->name }}</small></span></div></td><td>{{ $movement->location->name }}</td><td><b class="doc-number">{{ strtoupper(substr($movement->document_type,0,3)) }}-{{ $movement->document_id }}</b></td><td><b class="{{ $movement->quantity_delta>0?'text-positive':'text-negative' }}">{{ $movement->quantity_delta>0?'+':'' }}{{ $movement->quantity_delta }} {{ $movement->product->unit }}</b></td><td>{{ $movement->user->name }}</td><td>{{ $movement->reason ?: '—' }}</td></tr>@empty<tr><td colspan="7"><div class="empty-state"><b>Belum ada mutasi</b><p>Riwayat stok akan muncul saat transaksi disetujui atau diproses.</p></div></td></tr>@endforelse
</tbody></table></div><div class="pagination-wrap">{{ $movements->links() }}</div></section>
@endsection
