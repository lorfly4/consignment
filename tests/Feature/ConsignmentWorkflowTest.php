<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Location;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\Sale;
use App\Models\Settlement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryLedger;
use App\Services\ReturnService;
use App\Services\SaleService;
use App\Services\SettlementService;
use App\Services\StockOpnameService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ConsignmentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Location $location;

    private Supplier $supplier;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->location = Location::create(['code' => 'TOKO-01', 'name' => 'Toko Utama']);
        $this->supplier = Supplier::create([
            'code' => 'SUP-0001',
            'name' => 'Supplier Contoh',
            'commission_type' => 'percent',
            'commission_value' => 2000,
            'is_active' => true,
        ]);
        $this->product = Product::create([
            'supplier_id' => $this->supplier->id,
            'sku' => 'BRG-001',
            'name' => 'Barang Contoh',
            'category' => 'Umum',
            'unit' => 'pcs',
            'selling_price' => 10000,
            'commission_type' => 'inherit',
            'commission_value' => 0,
            'is_active' => true,
        ]);
    }

    public function test_receipt_adds_stock_only_after_approval(): void
    {
        $response = $this->actingAs($this->admin)->post(route('receipts.store'), [
            'supplier_id' => $this->supplier->id,
            'location_id' => $this->location->id,
            'received_on' => today()->toDateString(),
            'items' => [[
                'product_id' => $this->product->id,
                'quantity' => 8,
                'condition' => 'good',
                'unit_cost' => 6000,
            ]],
        ]);

        $receipt = Receipt::firstOrFail();
        $response->assertRedirect(route('receipts.index'));
        $this->assertSame('pending', $receipt->status);
        $this->assertSame(0, Inventory::sum('quantity'));

        $this->actingAs($this->admin)->post(route('receipts.approve', $receipt))->assertRedirect();
        $this->assertSame(8, Inventory::sum('quantity'));
        $this->assertSame(1, InventoryMovement::where('document_type', 'receipt')->count());
    }

    public function test_sale_calculates_commission_and_reduces_inventory_atomically(): void
    {
        app(InventoryLedger::class)->record($this->product->id, $this->location->id, 10, 'opening_balance', 1, $this->admin->id);

        $this->actingAs($this->admin)->post(route('sales.store'), [
            'location_id' => $this->location->id,
            'sold_at' => now()->toDateTimeString(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 3]],
        ])->assertRedirect(route('sales.index'));

        $sale = Sale::firstOrFail();
        $this->assertSame(30000, $sale->total_amount);
        $this->assertSame(6000, $sale->total_commission);
        $this->assertSame(24000, $sale->supplier_payable);
        $this->assertSame(7, Inventory::firstOrFail()->quantity);
    }

    public function test_sale_rejects_insufficient_stock_without_partial_writes(): void
    {
        $this->actingAs($this->admin)->post(route('sales.store'), [
            'location_id' => $this->location->id,
            'sold_at' => now()->toDateTimeString(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('stock');

        $this->assertSame(0, Sale::count());
        $this->assertSame(0, Inventory::count());
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_sale_idempotency_prevents_duplicate_stock_decrements(): void
    {
        app(InventoryLedger::class)->record($this->product->id, $this->location->id, 10, 'opening_balance', 1, $this->admin->id);
        $payload = [
            'location_id' => $this->location->id,
            'sold_at' => now()->toDateTimeString(),
            'idempotency_key' => (string) Str::uuid(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
        ];
        $service = app(SaleService::class);
        $first = $service->create($payload, $this->admin->id);
        $second = $service->create($payload, $this->admin->id);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Sale::count());
        $this->assertSame(8, Inventory::firstOrFail()->quantity);
    }

    public function test_product_fixed_commission_overrides_supplier_percentage(): void
    {
        $this->product->update(['commission_type' => 'fixed', 'commission_value' => 1200]);
        app(InventoryLedger::class)->record($this->product->id, $this->location->id, 3, 'opening_balance', 1, $this->admin->id);

        app(SaleService::class)->create([
            'location_id' => $this->location->id,
            'sold_at' => now()->toDateTimeString(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
        ], $this->admin->id);

        $sale = Sale::firstOrFail();
        $this->assertSame(2400, $sale->total_commission);
        $this->assertSame(17600, $sale->supplier_payable);
    }

    public function test_stock_opname_waits_for_approval_and_rejects_stale_counts(): void
    {
        app(InventoryLedger::class)->record($this->product->id, $this->location->id, 10, 'opening_balance', 1, $this->admin->id);
        $service = app(StockOpnameService::class);
        $opname = $service->create([
            'location_id' => $this->location->id,
            'counted_on' => today()->toDateString(),
            'reason' => 'Penghitungan bulanan',
            'items' => [[
                'product_id' => $this->product->id,
                'system_quantity' => 10,
                'counted_quantity' => 8,
            ]],
        ], $this->admin->id);
        $this->assertSame(10, Inventory::firstOrFail()->quantity);

        app(SaleService::class)->create([
            'location_id' => $this->location->id,
            'sold_at' => now()->toDateTimeString(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
        ], $this->admin->id);

        try {
            $service->approve($opname, $this->admin->id);
            $this->fail('A stale stock count must not overwrite newer movements.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('opname', $exception->errors());
        }

        $this->assertSame(9, Inventory::firstOrFail()->quantity);
        $this->assertSame('pending', $opname->fresh()->status);
    }

    public function test_settlement_supports_partial_payments_and_rejects_overpayment(): void
    {
        app(InventoryLedger::class)->record($this->product->id, $this->location->id, 5, 'opening_balance', 1, $this->admin->id);
        app(SaleService::class)->create([
            'location_id' => $this->location->id,
            'sold_at' => now()->toDateTimeString(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
        ], $this->admin->id);

        $service = app(SettlementService::class);
        $settlement = $service->create([
            'supplier_id' => $this->supplier->id,
            'period_start' => today()->startOfMonth()->toDateString(),
            'period_end' => today()->toDateString(),
        ], $this->admin->id);
        $this->assertSame(8000, $settlement->amount_due);
        $service->approve($settlement);
        $payment = $service->pay($settlement, [
            'amount' => 3000,
            'method' => 'transfer',
            'reference' => 'TRF-001',
            'paid_at' => now()->toDateTimeString(),
        ], $this->admin->id);

        $this->assertNotNull($payment->id);
        $this->assertSame('pending_approval', $payment->status);
        $this->assertSame(0, $settlement->fresh()->amount_paid);
        $service->approvePayment($payment, $this->admin->id);
        $this->assertSame('partially_paid', $settlement->fresh()->status);
        $this->assertSame(5000, $settlement->fresh()->amount_due - $settlement->fresh()->amount_paid);

        try {
            $service->pay($settlement, [
                'amount' => 5001,
                'method' => 'transfer',
                'paid_at' => now()->toDateTimeString(),
            ], $this->admin->id);
            $this->fail('Overpayment should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }

        $this->assertSame(1, Settlement::count());
        $this->assertSame(3000, $settlement->fresh()->amount_paid);
    }

    public function test_approved_supplier_return_adjustment_is_counted_once(): void
    {
        app(InventoryLedger::class)->record($this->product->id, $this->location->id, 5, 'opening_balance', 1, $this->admin->id);
        app(SaleService::class)->create([
            'location_id' => $this->location->id,
            'sold_at' => now()->toDateTimeString(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
        ], $this->admin->id);
        $return = app(ReturnService::class)->create([
            'supplier_id' => $this->supplier->id,
            'location_id' => $this->location->id,
            'type' => 'supplier_return',
            'reason' => 'Barang dikembalikan ke supplier',
            'items' => [[
                'product_id' => $this->product->id,
                'quantity' => 1,
                'condition' => 'good',
            ]],
        ], $this->admin->id);
        app(ReturnService::class)->approve($return, $this->admin->id);
        $this->assertSame(8000, $return->fresh()->total_amount);

        $settlement = app(SettlementService::class)->create([
            'supplier_id' => $this->supplier->id,
            'period_start' => today()->startOfMonth()->toDateString(),
            'period_end' => today()->toDateString(),
        ], $this->admin->id);

        $this->assertSame(8000, $settlement->returns_total);
        $this->assertSame(8000, $settlement->amount_due);
    }

    public function test_role_middleware_denies_supplier_management_to_cashier(): void
    {
        $cashier = User::factory()->create(['role' => 'kasir']);
        $this->actingAs($cashier)->get(route('suppliers.index'))->assertForbidden();
    }
}
