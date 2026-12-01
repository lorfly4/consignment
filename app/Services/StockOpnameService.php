<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\StockOpname;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockOpnameService
{
    public function __construct(
        private readonly DocumentNumber $numbers,
        private readonly InventoryLedger $inventory,
        private readonly AuditTrail $audit,
    ) {}

    public function create(array $data, int $userId): StockOpname
    {
        return DB::transaction(function () use ($data, $userId) {
            if (! empty($data['idempotency_key'])) {
                $existing = StockOpname::query()
                    ->where('created_by', $userId)
                    ->where('idempotency_key', $data['idempotency_key'])
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }

            $opname = StockOpname::create([
                'document_no' => $this->numbers->next('OPN'),
                'location_id' => $data['location_id'],
                'created_by' => $userId,
                'counted_on' => $data['counted_on'] ?? today(),
                'status' => 'pending',
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'reason' => $data['reason'] ?? null,
            ]);

            foreach ($data['items'] as $line) {
                $inventory = Inventory::query()
                    ->where('product_id', $line['product_id'])
                    ->where('location_id', $data['location_id'])
                    ->lockForUpdate()
                    ->first();
                $systemQuantity = isset($line['system_quantity'])
                    ? (int) $line['system_quantity']
                    : ($inventory?->quantity ?? 0);
                $countedQuantity = (int) $line['counted_quantity'];

                $opname->items()->create([
                    'product_id' => $line['product_id'],
                    'system_quantity' => $systemQuantity,
                    'counted_quantity' => $countedQuantity,
                    'variance' => $countedQuantity - $systemQuantity,
                ]);
            }

            $this->audit->record('created', $opname, null, $opname->toArray(), $data['reason'] ?? null);

            return $opname;
        });
    }

    public function approve(StockOpname $opname, int $approverId): void
    {
        DB::transaction(function () use ($opname, $approverId) {
            $locked = StockOpname::query()->whereKey($opname->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['opname' => 'Opname ini tidak lagi menunggu persetujuan.']);
            }

            $before = $locked->toArray();
            foreach ($locked->items as $item) {
                $currentQuantity = Inventory::query()
                    ->where('product_id', $item->product_id)
                    ->where('location_id', $locked->location_id)
                    ->lockForUpdate()
                    ->value('quantity') ?? 0;
                if ($currentQuantity !== $item->system_quantity) {
                    throw ValidationException::withMessages([
                        'opname' => 'Stok sistem berubah sejak penghitungan. Buat opname baru agar selisih tidak menimpa transaksi terbaru.',
                    ]);
                }
                if ($item->variance !== 0) {
                    $this->inventory->record(
                        $item->product_id,
                        $locked->location_id,
                        $item->variance,
                        'stock_opname',
                        $locked->id,
                        $approverId,
                        $locked->reason ?: 'Koreksi hasil stock opname',
                    );
                }
            }

            $locked->update(['status' => 'approved', 'approved_by' => $approverId]);
            $this->audit->record('approved', $locked, $before, $locked->fresh()->toArray(), $locked->reason);
        });
    }
}
