@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="page-heading heading-dashboard">
    <div><div class="eyebrow">RINGKASAN BISNIS</div><h1>Selamat pagi, {{ explode(' ', auth()->user()->name)[0] }} <span class="wave">✦</span></h1><p>Pantau operasional konsinyasi tokomu hari ini.</p></div>
    <div class="heading-actions"><a class="button button-soft" href="{{ route('reports.index') }}">▤ <span>Lihat laporan</span></a>@if(in_array(auth()->user()->role, ['admin','kasir']))<a class="button button-primary" href="{{ route('sales.create') }}">＋ <span>Catat penjualan</span></a>@endif</div>
</div>
<div class="metric-grid">
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Penjualan hari ini</span><span class="metric-icon icon-green">↗</span></div><div class="metric-value">Rp {{ number_format($salesToday, 0, ',', '.') }}</div><div class="metric-foot"><span class="trend-up">↑ 12,8%</span><span>dari hari sebelumnya</span></div><div class="metric-spark spark-green"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Unit stok tersedia</span><span class="metric-icon icon-blue">▦</span></div><div class="metric-value">{{ number_format($productsInStock, 0, ',', '.') }} <small>unit</small></div><div class="metric-foot"><span class="metric-neutral">{{ $supplierCount }} supplier aktif</span><span>di semua lokasi</span></div><div class="metric-spark spark-blue"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Tagihan supplier</span><span class="metric-icon icon-amber">◈</span></div><div class="metric-value">Rp {{ number_format($payables, 0, ',', '.') }}</div><div class="metric-foot"><span class="metric-neutral">{{ $pendingSettlements }} menunggu approval</span><span>belum dibayar</span></div><div class="metric-spark spark-amber"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Penerimaan menunggu</span><span class="metric-icon icon-violet">⇩</span></div><div class="metric-value">{{ str_pad((string) $pendingReceipts, 2, '0', STR_PAD_LEFT) }} <small>dokumen</small></div><div class="metric-foot"><span class="metric-alert">Perlu ditinjau</span><span>stok belum diperbarui</span></div><div class="metric-spark spark-violet"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div></article>
</div>
<div class="dashboard-grid">
    <section class="panel sales-chart-panel">
        <div class="panel-heading"><div><h2>Performa penjualan</h2><p>Tren penjualan sepanjang tahun {{ now()->year }}</p></div><span class="select-static">Tahun ini <b>⌄</b></span></div>
        <div class="chart-summary"><b>Rp {{ number_format(array_sum($chart->all()), 0, ',', '.') }}</b><span><i>↑</i> Ringkasan tahun berjalan</span></div>
        <div class="chart-wrap"><div class="chart-y-labels"><span>30 jt</span><span>20 jt</span><span>10 jt</span><span>0</span></div><div class="bar-chart">@foreach($chart as $month => $amount)<div class="bar-column"><div class="bar-track"><i class="{{ $month === (int) now()->format('n') ? 'bar-current' : '' }}" style="height: {{ $chart->max() > 0 ? max(5, (int) ($amount / $chart->max() * 100)) : 5 }}%"></i></div><small>{{ ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][$month-1] }}</small></div>@endforeach</div></div>
    </section>
    <section class="panel stock-panel">
        <div class="panel-heading"><div><h2>Perlu perhatian</h2><p>Barang dengan stok menipis</p></div><a class="text-link" href="{{ route('inventory.index') }}">Lihat semua <span>→</span></a></div>
        <div class="stock-list">@forelse($lowStock as $row)<div class="stock-row"><div class="product-thumb">{{ strtoupper(substr($row->product->name, 0, 1)) }}</div><div class="stock-info"><b>{{ $row->product->name }}</b><small>{{ $row->product->supplier->name }} · {{ $row->product->sku }}</small></div><span class="stock-count {{ $row->quantity < 4 ? 'stock-critical' : '' }}">{{ $row->quantity }} <small>{{ $row->product->unit }}</small></span></div>@empty<div class="empty-state compact"><span>✓</span><b>Stok aman</b><p>Belum ada barang yang perlu perhatian.</p></div>@endforelse</div>
        <a class="button button-outline button-wide" href="{{ route('inventory.index') }}">Kelola persediaan <span>→</span></a>
    </section>
</div>
<section class="panel recent-panel">
    <div class="panel-heading"><div><h2>Transaksi terbaru</h2><p>Aktivitas penjualan yang baru dicatat</p></div><a class="text-link" href="{{ route('sales.index') }}">Semua transaksi <span>→</span></a></div>
    <div class="table-wrap"><table><thead><tr><th>NO. TRANSAKSI</th><th>BARANG</th><th>WAKTU</th><th>TOTAL</th><th>STATUS</th></tr></thead><tbody>
        @forelse($recentSales as $sale)<tr><td><b class="doc-number">{{ $sale->document_no }}</b></td><td><div class="table-product"><span class="table-product-icon">{{ strtoupper(substr($sale->items->first()?->product?->name ?? 'P', 0, 1)) }}</span><span><b>{{ $sale->items->first()?->product?->name ?? 'Beberapa barang' }}</b><small>{{ max(0, $sale->items->count()-1) }} barang lainnya</small></span></div></td><td>{{ $sale->sold_at->format('d M Y, H:i') }}</td><td><b>Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</b></td><td><span class="status status-green"><i></i> Selesai</span></td></tr>@empty<tr><td colspan="5"><div class="empty-state"><b>Belum ada transaksi</b><p>Transaksi penjualan akan muncul di sini.</p></div></td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
