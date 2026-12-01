<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Receipt;
use App\Models\Sale;
use App\Models\Settlement;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $salesToday = Sale::query()->whereDate('sold_at', today())->where('status', 'completed')->sum('total_amount');
        $productsInStock = Inventory::query()->sum('quantity');
        $payables = Settlement::query()
            ->whereIn('status', ['approved', 'partially_paid'])
            ->selectRaw('COALESCE(SUM(amount_due - amount_paid), 0) as outstanding')
            ->value('outstanding');

        $monthExpression = match (DB::getDriverName()) {
            'mysql', 'mariadb' => 'MONTH(sold_at)',
            'pgsql' => 'EXTRACT(MONTH FROM sold_at)',
            default => 'CAST(strftime("%m", sold_at) AS INTEGER)',
        };
        $monthlySales = Sale::query()
            ->selectRaw($monthExpression.' as month, SUM(total_amount) as total')
            ->where('status', 'completed')
            ->whereYear('sold_at', now()->year)
            ->groupBy('month')
            ->pluck('total', 'month');

        $chart = collect(range(1, 12))->mapWithKeys(function (int $month) use ($monthlySales) {
            $key = str_pad((string) $month, 2, '0', STR_PAD_LEFT);

            return [$month => (int) ($monthlySales[$key] ?? 0)];
        });

        return view('dashboard', [
            'salesToday' => (int) $salesToday,
            'productsInStock' => (int) $productsInStock,
            'payables' => (int) $payables,
            'supplierCount' => Supplier::where('is_active', true)->count(),
            'pendingReceipts' => Receipt::where('status', 'pending')->count(),
            'pendingSettlements' => Settlement::where('status', 'pending_approval')->count(),
            'recentSales' => Sale::with('items.product.supplier')->latest('sold_at')->limit(6)->get(),
            'lowStock' => Inventory::with('product.supplier')->where('quantity', '<', 10)->orderBy('quantity')->limit(5)->get(),
            'chart' => $chart,
        ]);
    }
}
