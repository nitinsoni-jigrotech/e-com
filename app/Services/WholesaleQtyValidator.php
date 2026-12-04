<?php

namespace App\Services;

use App\Models\Product;

class WholesaleQtyValidator
{
    public function validate(Product $product, int $qty): ?string
    {
        $min = max(1, (int) $product->min_order_qty);
        $step = $product->effectiveQtyStep();

        if ($qty < $min) {
            return "{$product->name} requires a minimum order of {$min} pcs.";
        }

        if ($product->max_order_qty !== null && $qty > (int) $product->max_order_qty) {
            return "{$product->name} allows a maximum order of {$product->max_order_qty} pcs.";
        }

        if (($qty - $min) % $step !== 0) {
            return "{$product->name} must be ordered in steps of {$step} pcs starting from {$min}.";
        }

        return null;
    }
}
