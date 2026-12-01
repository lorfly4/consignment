<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'supplier_id', 'sku', 'name', 'category', 'unit', 'barcode',
        'selling_price', 'commission_type', 'commission_value', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'selling_price' => 'integer', 'commission_value' => 'integer'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }
}
