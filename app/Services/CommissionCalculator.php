<?php

namespace App\Services;

use App\Models\Product;

class CommissionCalculator
{
    public function perUnit(Product $product): int
    {
        $type = $product->commission_type === 'inherit'
            ? $product->supplier->commission_type
            : $product->commission_type;
        $value = $product->commission_type === 'inherit'
            ? $product->supplier->commission_value
            : $product->commission_value;

        if ($type === 'fixed') {
            return min($product->selling_price, $value);
        }

        return intdiv(($product->selling_price * $value) + 5000, 10000);
    }
}
