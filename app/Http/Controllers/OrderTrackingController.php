<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderTrackRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function showForm(): View
    {
        return view('storefront.orders.track', ['order' => null]);
    }

    public function lookup(OrderTrackRequest $request): View|RedirectResponse
    {
        $data = $request->validated();
        $inputDigits = preg_replace('/\D+/', '', $data['phone']) ?? '';
        $inputLast10 = strlen($inputDigits) >= 10 ? substr($inputDigits, -10) : $inputDigits;

        $order = Order::query()
            ->with(['items', 'statusLogs'])
            ->where('order_number', $data['order_number'])
            ->first();

        if (! $order) {
            return back()->withInput()->withErrors([
                'order_number' => 'No order found matching that order number and phone number.',
            ]);
        }

        $storedDigits = preg_replace('/\D+/', '', $order->customer_phone) ?? '';
        $storedLast10 = strlen($storedDigits) >= 10 ? substr($storedDigits, -10) : $storedDigits;

        if ($inputLast10 === '' || ! hash_equals($storedLast10, $inputLast10)) {
            return back()->withInput()->withErrors([
                'order_number' => 'No order found matching that order number and phone number.',
            ]);
        }

        return view('storefront.orders.track', compact('order'));
    }
}
