<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(
        private readonly DocumentNumber $numbers,
        private readonly InventoryLedger $inventory,
        private readonly AuditTrail $audit,
        private readonly CommissionCalculator $commissionCalculator,
    ) {}

    public function create(array $data, int $userId): Sale
    {
        try {
            return DB::transaction(function () use ($data, $userId) {
                if (! empty($data['idempotency_key'])) {
                    $existing = Sale::query()
                        ->where('created_by', $userId)
                        ->where('idempotency_key', $data['idempotency_key'])
                        ->first();
                    if ($existing) {
                        return $existing;
                    }
                }

                $sale = Sale::create([
                    'document_no' => $this->numbers->next('SAL'),
                    'location_id' => $data['location_id'],
                    'created_by' => $userId,
                    'idempotency_key' => $data['idempotency_key'] ?? null,
                    'sold_at' => $data['sold_at'],
                    'total_amount' => 0,
                    'total_commission' => 0,
                    'supplier_payable' => 0,
                    'status' => 'completed',
                ]);

                $grossTotal = 0;
                $commissionTotal = 0;
                $payableTotal = 0;

                foreach ($data['items'] as $line) {
                    $product = Product::query()->with('supplier')->whereKey($line['product_id'])->lockForUpdate()->firstOrFail();
                    if (! $product->is_active) {
                        throw ValidationException::withMessages(['items' => 'Barang nonaktif tidak dapat dijual.']);
                    }

                    $quantity = (int) $line['quantity'];
                    $unitPrice = $product->selling_price;
                    if (isset($line['unit_price']) && (int) $line['unit_price'] !== $unitPrice) {
                        throw ValidationException::withMessages([
                            'items' => 'Harga barang berubah sejak formulir dibuka. Muat ulang data barang sebelum menyinkronkan.',
                        ]);
                    }
                    $gross = $unitPrice * $quantity;

                    $commission = min($gross, $this->commissionCalculator->perUnit($product) * $quantity);
                    $payable = $gross - $commission;

                    $sale->items()->create([
                        'product_id' => $product->id,
                        'supplier_id' => $product->supplier_id,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'commission_amount' => $commission,
                        'supplier_payable' => $payable,
                    ]);

                    $this->inventory->record(
                        $product->id,
                        $data['location_id'],
                        -$quantity,
                        'sale',
                        $sale->id,
                        $userId,
                    );

                    $grossTotal += $gross;
                    $commissionTotal += $commission;
                    $payableTotal += $payable;
                }

                $sale->update([
                    'total_amount' => $grossTotal,
                    'total_commission' => $commissionTotal,
                    'supplier_payable' => $payableTotal,
                ]);
                $this->audit->record('created', $sale, null, $sale->fresh()->toArray());

                return $sale;
            });
        } catch (QueryException $exception) {
            if (! empty($data['idempotency_key'])) {
                $existing = Sale::query()
                    ->where('created_by', $userId)
                    ->where('idempotency_key', $data['idempotency_key'])
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }

            throw $exception;
        }
    }
}
