<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierPayment extends Model
{
    protected $fillable = [
        'document_no', 'settlement_id', 'created_by', 'approved_by', 'amount', 'method', 'reference', 'paid_at', 'status',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'amount' => 'integer'];
    }
}
