<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpname extends Model
{
    protected $fillable = [
        'document_no', 'location_id', 'created_by', 'approved_by', 'counted_on', 'status', 'idempotency_key', 'reason',
    ];

    protected function casts(): array
    {
        return ['counted_on' => 'date'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }
}
