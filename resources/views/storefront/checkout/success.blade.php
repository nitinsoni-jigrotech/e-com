<x-storefront-layout :title="'Order Placed — ' . $order->order_number">
    <section class="max-w-4xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-6 sm:p-8 text-center space-y-4">
            <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-emerald-600 text-white text-xl font-bold">✓</div>
            <div class="space-y-1">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-secondary">Order Placed Successfully!</h1>
                <p class="text-sm text-slate-600">
                    Order Number: <strong class="font-mono text-secondary">{{ $order->order_number }}</strong>
                    &middot; Status: <strong class="uppercase">{{ $order->status }}</strong>
                    &middot; Payment: <strong class="uppercase text-rose-700">{{ $order->payment_status }}</strong>
                </p>
            </div>

            <div class="pt-2">
                <a href="{{ $whatsAppOrderUrl }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center justify-center gap-2 px-8 py-4 rounded-xl bg-emerald-600 text-white text-base font-bold shadow-lg hover:bg-emerald-700 transition">
                    Send order on WhatsApp &rarr;
                </a>
                <p class="mt-2 text-xs text-slate-500">Clicking opens WhatsApp with your prefilled order summary for payment &amp; dispatch confirmation.</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm border-b border-slate-100 pb-4">
                <div><span class="text-slate-500">Customer:</span> <span class="font-semibold">{{ $order->customer_name }}</span></div>
                <div><span class="text-slate-500">Phone:</span> <span class="font-semibold">{{ $order->customer_phone }}</span></div>
                <div><span class="text-slate-500">Shop Name:</span> <span class="font-semibold">{{ $order->shop_name }}</span></div>
                <div><span class="text-slate-500">GSTIN:</span> <span class="font-mono">{{ $order->gst_number ?? 'N/A' }}</span></div>
                <div class="sm:col-span-2"><span class="text-slate-500">Shipping Address:</span> {{ $order->shipping_address }}</div>
            </div>

            <div class="divide-y divide-slate-100 text-sm">
                @foreach ($order->items as $item)
                    <div class="py-2.5 flex justify-between gap-4">
                        <div>
                            <div class="font-semibold text-secondary">{{ $item->product_name }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $item->variant_label ? $item->variant_label . ' · ' : '' }}SKU: {{ $item->sku }} &middot; Qty: {{ $item->qty }} &times; &#8377;{{ number_format((float) $item->unit_price, 2) }}
                            </div>
                        </div>
                        <div class="font-bold tabular-nums">&#8377;{{ number_format((float) $item->line_total, 2) }}</div>
                    </div>
                @endforeach
            </div>

            <div class="border-t border-slate-200 pt-3 space-y-1.5 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-600">Subtotal</span>
                    <span class="tabular-nums">&#8377;{{ number_format((float) $order->subtotal, 2) }}</span>
                </div>
                @if ((float) $order->discount_amount > 0)
                    <div class="flex justify-between text-emerald-700">
                        <span>Discount ({{ $order->coupon_code }})</span>
                        <span class="tabular-nums">-&#8377;{{ number_format((float) $order->discount_amount, 2) }}</span>
                    </div>
                @endif
                <div class="flex justify-between text-base font-extrabold text-secondary pt-1">
                    <span>Total Amount</span>
                    <span class="tabular-nums">&#8377;{{ number_format((float) $order->total_amount, 2) }}</span>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
            <a href="{{ route('orders.track') }}" class="text-primary font-semibold hover:underline">Track Order Status</a>
            <a href="{{ route('home') }}" class="text-slate-600 hover:underline">Continue Browsing Parts &rarr;</a>
        </div>
    </section>
</x-storefront-layout>
