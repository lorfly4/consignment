<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id', 'product_id', 'supplier_id', 'quantity', 'unit_price', 'commission_amount', 'supplier_payable',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'integer',
            'commission_amount' => 'integer',
            'supplier_payable' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function settlements(): BelongsToMany
    {
        return $this->belongsToMany(Settlement::class, 'settlement_items');
    }
}
