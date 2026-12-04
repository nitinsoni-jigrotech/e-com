<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function transitionStatus(Order $order, string $newStatus, ?int $changedBy = null, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $changedBy, $note): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $lockedOrder->canTransitionTo($newStatus)) {
                throw ValidationException::withMessages([
                    'status' => "Transition from '{$lockedOrder->status}' to '{$newStatus}' is not allowed.",
                ]);
            }

            $fromStatus = $lockedOrder->status;

            if ($newStatus === Order::STATUS_CANCELLED) {
                $this->restoreInventoryAndCoupon($lockedOrder);
            }

            $lockedOrder->update(['status' => $newStatus]);

            OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'from_status' => $fromStatus,
                'to_status' => $newStatus,
                'changed_by' => $changedBy,
                'note' => $note,
                'created_at' => now(),
            ]);

            return $lockedOrder->fresh(['items', 'statusLogs.changedByUser', 'coupon']);
        });
    }

    private function restoreInventoryAndCoupon(Order $order): void
    {
        $items = $order->items()->orderBy('product_id')->orderBy('product_variant_id')->get();

        foreach ($items as $item) {
            if ($item->product_variant_id) {
                $variant = ProductVariant::query()->whereKey($item->product_variant_id)->lockForUpdate()->first();
                if ($variant) {
                    $variant->increment('stock', $item->qty);
                }
            } elseif ($item->product_id) {
                $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->first();
                if ($product) {
                    $product->increment('stock', $item->qty);
                }
            }
        }

        if ($order->coupon_id) {
            $coupon = Coupon::query()->whereKey($order->coupon_id)->lockForUpdate()->first();
            if ($coupon && $coupon->used_count > 0) {
                $coupon->decrement('used_count');
            }
        }
    }
}
