<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Receipt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceiptService
{
    public function __construct(
        private readonly DocumentNumber $numbers,
        private readonly InventoryLedger $inventory,
        private readonly AuditTrail $audit,
    ) {}

    public function create(array $data, int $userId): Receipt
    {
        return DB::transaction(function () use ($data, $userId) {
            $receipt = Receipt::create([
                'document_no' => $this->numbers->next('RCV'),
                'supplier_id' => $data['supplier_id'],
                'location_id' => $data['location_id'],
                'created_by' => $userId,
                'received_on' => $data['received_on'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                if ($product->supplier_id !== (int) $data['supplier_id']) {
                    throw ValidationException::withMessages([
                        'items' => 'Barang yang diterima harus dimiliki supplier pada dokumen ini.',
                    ]);
                }

                $receipt->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'condition' => $item['condition'],
                    'unit_cost' => $item['unit_cost'] ?? 0,
                ]);
            }

            $this->audit->record('created', $receipt, null, $receipt->toArray());

            return $receipt;
        });
    }

    public function approve(Receipt $receipt, int $approverId): void
    {
        DB::transaction(function () use ($receipt, $approverId) {
            $locked = Receipt::query()->whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['receipt' => 'Dokumen ini tidak lagi menunggu persetujuan.']);
            }

            $before = $locked->toArray();
            foreach ($locked->items as $item) {
                if ($item->condition === 'good') {
                    $this->inventory->record(
                        $item->product_id,
                        $locked->location_id,
                        $item->quantity,
                        'receipt',
                        $locked->id,
                        $approverId,
                    );
                }
            }

            $locked->update(['status' => 'approved', 'approved_by' => $approverId]);
            $this->audit->record('approved', $locked, $before, $locked->fresh()->toArray());
        });
    }
}
