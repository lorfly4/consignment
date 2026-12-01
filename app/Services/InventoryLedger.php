<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryLedger
{
    public function record(
        int $productId,
        int $locationId,
        int $delta,
        string $documentType,
        int $documentId,
        int $userId,
        ?string $reason = null,
    ): InventoryMovement {
        $inventory = Inventory::query()->firstOrCreate(
            ['product_id' => $productId, 'location_id' => $locationId],
            ['quantity' => 0],
        );
        $inventory = Inventory::query()->whereKey($inventory->id)->lockForUpdate()->firstOrFail();

        if ($inventory->quantity + $delta < 0) {
            throw ValidationException::withMessages([
                'stock' => 'Stok tidak mencukupi. Transaksi tidak dapat diproses.',
            ]);
        }

        $movement = InventoryMovement::create([
            'product_id' => $productId,
            'location_id' => $locationId,
            'user_id' => $userId,
            'document_type' => $documentType,
            'document_id' => $documentId,
            'quantity_delta' => $delta,
            'reason' => $reason,
        ]);

        DB::table('inventory')->where('id', $inventory->id)->update([
            'quantity' => $inventory->quantity + $delta,
            'updated_at' => now(),
        ]);

        return $movement;
    }
}
