<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Location;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\ReturnRecord;
use App\Models\Sale;
use App\Models\Settlement;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\ReceiptService;
use App\Services\ReturnService;
use App\Services\SaleService;
use App\Services\SettlementService;
use App\Services\StockOpnameService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationsController extends Controller
{
    public function inventory(Request $request): View
    {
        $inventory = Inventory::query()
            ->with(['product.supplier', 'location'])
            ->when($request->filled('q'), fn ($query) => $query->whereHas('product', fn ($product) => $product
                ->where('name', 'like', '%'.$request->string('q').'%')
                ->orWhere('sku', 'like', '%'.$request->string('q').'%')))
            ->when($request->filled('location'), fn ($query) => $query->where('location_id', $request->integer('location')))
            ->orderBy('quantity')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.index', ['inventory' => $inventory, 'locations' => Location::orderBy('name')->get()]);
    }

    public function movements(): View
    {
        $movements = InventoryMovement::with(['product.supplier', 'location', 'user'])->latest()->paginate(20);

        return view('inventory.movements', compact('movements'));
    }

    public function opnames(): View
    {
        $opnames = StockOpname::with(['items.product', 'items'])->latest()->paginate(15);

        return view('inventory.opnames', compact('opnames'));
    }

    public function createOpname(): View
    {
        return view('inventory.opname-form', $this->formData());
    }

    public function storeOpname(Request $request, StockOpnameService $service): RedirectResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'counted_on' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:4', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.counted_quantity' => ['required', 'integer', 'min:0'],
            'items.*.system_quantity' => ['sometimes', 'integer', 'min:0'],
        ]);
        $opname = $service->create($data, (int) $request->user()->id);

        return redirect()->route('opnames.index')->with('success', 'Opname '.$opname->document_no.' tersimpan dan menunggu persetujuan.');
    }

    public function approveOpname(StockOpname $opname, StockOpnameService $service): RedirectResponse
    {
        $service->approve($opname, (int) auth()->id());

        return back()->with('success', 'Opname disetujui dan selisih stok dicatat sebagai mutasi.');
    }

    public function receipts(): View
    {
        $receipts = Receipt::with(['supplier', 'location', 'items.product'])->latest()->paginate(15);

        return view('receipts.index', compact('receipts'));
    }

    public function createReceipt(): View
    {
        return view('receipts.form', $this->formData());
    }

    public function storeReceipt(Request $request, ReceiptService $service): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'location_id' => ['required', 'exists:locations,id'],
            'received_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.condition' => ['required', 'in:good,damaged'],
            'items.*.unit_cost' => ['nullable', 'integer', 'min:0'],
        ]);
        $receipt = $service->create($data, (int) $request->user()->id);

        return redirect()->route('receipts.index')->with('success', 'Penerimaan '.$receipt->document_no.' tersimpan dan menunggu persetujuan.');
    }

    public function approveReceipt(Receipt $receipt, ReceiptService $service): RedirectResponse
    {
        $service->approve($receipt, (int) auth()->id());

        return back()->with('success', 'Penerimaan disetujui dan stok barang baik telah diperbarui.');
    }

    public function sales(): View
    {
        $sales = Sale::with(['items.product.supplier', 'location'])->latest('sold_at')->paginate(15);

        return view('sales.index', compact('sales'));
    }

    public function createSale(): View
    {
        return view('sales.form', $this->formData());
    }

    public function storeSale(Request $request, SaleService $service): RedirectResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'sold_at' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);
        $sale = $service->create($data, (int) $request->user()->id);

        return redirect()->route('sales.index')->with('success', 'Penjualan '.$sale->document_no.' berhasil diproses.');
    }

    public function syncOfflineSale(Request $request, SaleService $service)
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'location_id' => ['required', 'exists:locations,id'],
            'sold_at' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['sometimes', 'integer', 'min:1'],
        ]);
        $sale = $service->create($data, (int) $request->user()->id);

        return response()->json(['synced' => true, 'document_no' => $sale->document_no, 'id' => $sale->id]);
    }

    public function syncOfflineOpname(Request $request, StockOpnameService $service)
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'location_id' => ['required', 'exists:locations,id'],
            'counted_on' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:4', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.counted_quantity' => ['required', 'integer', 'min:0'],
            'items.*.system_quantity' => ['required', 'integer', 'min:0'],
        ]);
        $opname = $service->create($data, (int) $request->user()->id);

        return response()->json(['synced' => true, 'document_no' => $opname->document_no, 'id' => $opname->id]);
    }

    public function offlineMasterData()
    {
        return response()->json([
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'products' => Product::where('is_active', true)->with('inventories:id,product_id,location_id,quantity')
                ->orderBy('name')->get(['id', 'sku', 'name', 'category', 'unit', 'supplier_id', 'selling_price'])
                ->map(fn (Product $product) => [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'category' => $product->category,
                    'unit' => $product->unit,
                    'supplier_id' => $product->supplier_id,
                    'selling_price' => $product->selling_price,
                    'barcode' => $product->barcode,
                    'stocks' => $product->inventories->pluck('quantity', 'location_id'),
                ]),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'updated_at' => now()->toIso8601String(),
            'owner_id' => auth()->id(),
            'csrf_token' => csrf_token(),
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function returns(): View
    {
        $returns = ReturnRecord::with(['supplier', 'location', 'items.product'])->latest()->paginate(15);

        return view('returns.index', compact('returns'));
    }

    public function createReturn(): View
    {
        return view('returns.form', $this->formData());
    }

    public function storeReturn(Request $request, ReturnService $service): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'location_id' => ['required', 'exists:locations,id'],
            'type' => ['required', 'in:customer_to_store,supplier_return'],
            'reason' => ['required', 'string', 'min:4', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.condition' => ['required', 'in:good,damaged'],
        ]);
        $return = $service->create($data, (int) $request->user()->id);

        return redirect()->route('returns.index')->with('success', 'Retur '.$return->document_no.' tersimpan dan menunggu persetujuan.');
    }

    public function approveReturn(ReturnRecord $return, ReturnService $service): RedirectResponse
    {
        $service->approve($return, (int) auth()->id());

        return back()->with('success', 'Retur disetujui dan mutasi stok dicatat.');
    }

    public function settlements(): View
    {
        $settlements = Settlement::with(['supplier', 'payments'])->latest()->paginate(15);

        return view('settlements.index', compact('settlements'));
    }

    public function createSettlement(): View
    {
        return view('settlements.form', ['suppliers' => Supplier::where('is_active', true)->orderBy('name')->get()]);
    }

    public function storeSettlement(Request $request, SettlementService $service): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);
        $settlement = $service->create($data, (int) $request->user()->id);

        return redirect()->route('settlements.index')->with('success', 'Settlement '.$settlement->document_no.' menunggu persetujuan.');
    }

    public function approveSettlement(Settlement $settlement, SettlementService $service): RedirectResponse
    {
        $service->approve($settlement);

        return back()->with('success', 'Settlement disetujui.');
    }

    public function storePayment(Request $request, Settlement $settlement, SettlementService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', 'in:transfer,cash,other'],
            'reference' => ['nullable', 'string', 'max:150'],
            'paid_at' => ['required', 'date'],
        ]);
        $payment = $service->pay($settlement, $data, (int) $request->user()->id);

        return back()->with('success', 'Pembayaran '.$payment->document_no.' tersimpan dan menunggu persetujuan.');
    }

    public function approvePayment(SupplierPayment $payment, SettlementService $service): RedirectResponse
    {
        $service->approvePayment($payment, (int) auth()->id());

        return back()->with('success', 'Pembayaran disetujui dan saldo settlement diperbarui.');
    }

    public function reports(Request $request): View
    {
        $start = $request->date('start')?->startOfDay() ?? now()->startOfMonth();
        $end = $request->date('end')?->endOfDay() ?? now()->endOfDay();
        $sales = Sale::query()->with('items.supplier')
            ->where('status', 'completed')->whereBetween('sold_at', [$start, $end])
            ->orderByDesc('sold_at')->paginate(15)->withQueryString();
        $totals = DB::table('sales')->where('status', 'completed')->whereBetween('sold_at', [$start, $end])
            ->selectRaw('COALESCE(SUM(total_amount),0) as gross, COALESCE(SUM(total_commission),0) as commission, COALESCE(SUM(supplier_payable),0) as payable')
            ->first();

        return view('reports.index', compact('sales', 'totals', 'start', 'end'));
    }

    public function exportReports(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date', 'after_or_equal:start'],
        ]);
        $start = $data['start'] ?? now()->startOfMonth()->toDateString();
        $end = $data['end'] ?? now()->toDateString();
        $sales = Sale::with(['items.supplier'])
            ->where('status', 'completed')
            ->whereBetween('sold_at', [$start.' 00:00:00', $end.' 23:59:59'])
            ->orderBy('sold_at')
            ->get();

        return response()->streamDownload(function () use ($sales) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['No. transaksi', 'Tanggal', 'Penjualan kotor (Rp)', 'Komisi (Rp)', 'Hak supplier (Rp)', 'Jumlah item']);
            foreach ($sales as $sale) {
                fputcsv($output, [
                    $sale->document_no,
                    $sale->sold_at->format('Y-m-d H:i:s'),
                    $sale->total_amount,
                    $sale->total_commission,
                    $sale->supplier_payable,
                    $sale->items->sum('quantity'),
                ]);
            }
            fclose($output);
        }, 'laporan-penjualan-'.$start.'-'.$end.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function formData(): array
    {
        return [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'products' => Product::where('is_active', true)->with(['supplier', 'inventories'])->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
