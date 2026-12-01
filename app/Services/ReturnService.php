<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ReturnRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnService
{
    public function __construct(
        private readonly DocumentNumber $numbers,
        private readonly InventoryLedger $inventory,
        private readonly AuditTrail $audit,
        private readonly CommissionCalculator $commissionCalculator,
    ) {}

    public function create(array $data, int $userId): ReturnRecord
    {
        return DB::transaction(function () use ($data, $userId) {
            $record = ReturnRecord::create([
                'document_no' => $this->numbers->next('RET'),
                'supplier_id' => $data['supplier_id'],
                'location_id' => $data['location_id'],
                'created_by' => $userId,
                'type' => $data['type'],
                'status' => 'pending',
                'reason' => $data['reason'],
                'total_amount' => 0,
            ]);

            $total = 0;
            foreach ($data['items'] as $line) {
                $product = Product::query()->whereKey($line['product_id'])->lockForUpdate()->firstOrFail();
                if ($product->supplier_id !== (int) $data['supplier_id']) {
                    throw ValidationException::withMessages(['items' => 'Barang retur tidak sesuai dengan supplier.']);
                }

                $price = $product->selling_price;
                $supplierCredit = $price - $this->commissionCalculator->perUnit($product);
                $record->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $line['quantity'],
                    'condition' => $line['condition'],
                    'unit_price' => $data['type'] === 'supplier_return' ? $supplierCredit : $price,
                ]);
                $total += ($data['type'] === 'supplier_return' ? $supplierCredit : $price) * (int) $line['quantity'];
            }

            $record->update(['total_amount' => $total]);
            $this->audit->record('created', $record, null, $record->fresh()->toArray(), $data['reason']);

            return $record;
        });
    }

    public function approve(ReturnRecord $record, int $approverId): void
    {
        DB::transaction(function () use ($record, $approverId) {
            $locked = ReturnRecord::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['return' => 'Dokumen ini tidak lagi menunggu persetujuan.']);
            }
            $before = $locked->toArray();

            foreach ($locked->items as $item) {
                $delta = match ([$locked->type, $item->condition]) {
                    ['customer_to_store', 'good'] => $item->quantity,
                    ['supplier_return', 'good'] => -$item->quantity,
                    default => 0,
                };
                if ($delta !== 0) {
                    $this->inventory->record(
                        $item->product_id,
                        $locked->location_id,
                        $delta,
                        'return',
                        $locked->id,
                        $approverId,
                        $locked->reason,
                    );
                }
            }

            $locked->update(['status' => 'approved', 'approved_by' => $approverId]);
            $this->audit->record('approved', $locked, $before, $locked->fresh()->toArray(), $locked->reason);
        });
    }
}
