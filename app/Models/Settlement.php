<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Settlement extends Model
{
    protected $fillable = [
        'document_no', 'supplier_id', 'created_by', 'period_start', 'period_end',
        'sales_total', 'commission_total', 'returns_total', 'amount_due', 'amount_paid', 'status',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'sales_total' => 'integer',
            'commission_total' => 'integer',
            'returns_total' => 'integer',
            'amount_due' => 'integer',
            'amount_paid' => 'integer',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function saleItems(): BelongsToMany
    {
        return $this->belongsToMany(SaleItem::class, 'settlement_items');
    }
}
