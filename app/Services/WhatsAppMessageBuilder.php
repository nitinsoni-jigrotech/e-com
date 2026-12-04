<?php

namespace App\Services;

use App\Models\Order;

class WhatsAppMessageBuilder
{
    public function buildCustomerOrderMessage(Order $order): string
    {
        $order->loadMissing('items');

        $lines = [
            "Hello! New Wholesale Order *{$order->order_number}*",
            "Shop: {$order->shop_name}",
            "Name: {$order->customer_name} ({$order->customer_phone})",
        ];

        if ($order->gst_number) {
            $lines[] = "GST: {$order->gst_number}";
        }

        $lines[] = "Address: {$order->shipping_address}";
        $lines[] = '';
        $lines[] = '*Items:*';

        foreach ($order->items as $item) {
            $variant = $item->variant_label ? " [{$item->variant_label}]" : '';
            $lines[] = "- {$item->product_name}{$variant} (SKU: {$item->sku}) x {$item->qty} = Rs. " . number_format((float) $item->line_total, 2);
        }

        $lines[] = '';
        $lines[] = 'Subtotal: Rs. ' . number_format((float) $order->subtotal, 2);

        if ((float) $order->discount_amount > 0) {
            $lines[] = "Discount ({$order->coupon_code}): -Rs. " . number_format((float) $order->discount_amount, 2);
        }

        $lines[] = '*Total: Rs. ' . number_format((float) $order->total_amount, 2) . '*';
        $lines[] = 'Payment Status: ' . strtoupper($order->payment_status);

        if ($order->customer_note) {
            $lines[] = "Note: {$order->customer_note}";
        }

        return implode("\n", $lines);
    }

    public function buildAdminStatusUpdateMessage(Order $order): string
    {
        $statusLines = match ($order->status) {
            Order::STATUS_PENDING => "Your wholesale order *{$order->order_number}* is currently *PENDING* confirmation.",
            Order::STATUS_CONFIRMED => "Good news! Your wholesale order *{$order->order_number}* has been *CONFIRMED* and is being packed.",
            Order::STATUS_DISPATCHED => "Your wholesale order *{$order->order_number}* has been *DISPATCHED* from our warehouse.",
            Order::STATUS_DELIVERED => "Your wholesale order *{$order->order_number}* has been marked *DELIVERED*. Thank you for doing business with us!",
            Order::STATUS_CANCELLED => "Update: Your wholesale order *{$order->order_number}* has been *CANCELLED*. Please reply if you need assistance.",
            default => "Update on your order *{$order->order_number}*: Status is *" . strtoupper($order->status) . '*.',
        };

        $lines = [
            "Hello {$order->customer_name} ({$order->shop_name}),",
            $statusLines,
            'Order Total: Rs. ' . number_format((float) $order->total_amount, 2),
        ];

        if ($order->payment_status === Order::PAYMENT_UNPAID && $order->status !== Order::STATUS_CANCELLED) {
            $lines[] = 'Payment Status: *UNPAID* — Please complete payment at your earliest convenience.';
        } else {
            $lines[] = 'Payment Status: ' . strtoupper($order->payment_status);
        }

        if ($order->payment_note) {
            $lines[] = "Payment Note: {$order->payment_note}";
        }

        return implode("\n", $lines);
    }

    public function buildWaMeUrl(string $phone, string $message): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $countryCode = preg_replace('/\D+/', '', (string) env('DEFAULT_COUNTRY_CODE', '91')) ?: '91';

        if (strlen($digits) === 10) {
            $digits = $countryCode . $digits;
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }
}
