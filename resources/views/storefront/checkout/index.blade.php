<x-storefront-layout title="Wholesale Checkout">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl sm:text-3xl font-bold text-secondary">Wholesale Checkout</h1>
            <a href="{{ route('cart.index') }}" class="text-sm text-primary hover:underline">&larr; Back to Cart</a>
        </div>

        <form method="POST" action="{{ route('checkout.store') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-secondary">Buyer &amp; Shop Shipping Details</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name <span class="text-rose-600">*</span></label>
                        <input type="text" name="customer_name" value="{{ old('customer_name', $user?->name) }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp / Phone <span class="text-rose-600">*</span></label>
                        <input type="text" name="customer_phone" value="{{ old('customer_phone', $user?->phone) }}" placeholder="10-digit mobile number" required class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Shop / Business Name <span class="text-rose-600">*</span></label>
                        <input type="text" name="shop_name" value="{{ old('shop_name', $user?->shop_name) }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">GST Number (Optional)</label>
                        <input type="text" name="gst_number" value="{{ old('gst_number', $user?->gst_number) }}" maxlength="15" placeholder="15-character GSTIN" class="w-full rounded-lg border-slate-300 text-sm uppercase font-mono focus:border-primary focus:ring-primary">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Shipping Address <span class="text-rose-600">*</span></label>
                    <textarea name="shipping_address" rows="3" required class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">{{ old('shipping_address', $user?->default_address) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Order / Courier Notes (Optional)</label>
                    <textarea name="customer_note" rows="2" placeholder="Preferred courier, packing instructions..." class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">{{ old('customer_note') }}</textarea>
                </div>
            </div>

            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-secondary">Order Review</h2>
                <div class="divide-y divide-slate-100 text-sm">
                    @foreach ($summary['items'] as $item)
                        @php
                            $price = $item->variant ? (float) $item->variant->price : (float) $item->product->price;
                        @endphp
                        <div class="py-2.5 flex justify-between gap-3">
                            <div>
                                <div class="font-medium text-secondary">{{ $item->product->name }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $item->variant ? $item->variant->label . ' · ' : '' }}Qty: {{ $item->qty }} &times; &#8377;{{ number_format($price, 2) }}
                                </div>
                            </div>
                            <div class="font-semibold tabular-nums shrink-0">&#8377;{{ number_format($price * $item->qty, 2) }}</div>
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-slate-200 pt-3 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-600">Subtotal</span>
                        <span class="font-semibold tabular-nums">&#8377;{{ number_format($summary['subtotal'], 2) }}</span>
                    </div>
                    @if ($summary['discount'] > 0)
                        <div class="flex justify-between text-emerald-700">
                            <span>Coupon ({{ $summary['coupon']?->code }})</span>
                            <span class="font-semibold tabular-nums">-&#8377;{{ number_format($summary['discount'], 2) }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-lg font-extrabold text-secondary pt-2 border-t border-slate-100">
                        <span>Total Payable</span>
                        <span class="tabular-nums">&#8377;{{ number_format($summary['total'], 2) }}</span>
                    </div>
                </div>

                <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
                    Offline Payment: No gateway or QR required here. After placing order, send your order directly on WhatsApp to finalize payment &amp; dispatch.
                </div>

                <button type="submit" class="w-full py-3.5 rounded-xl bg-primary text-white text-sm font-bold hover:opacity-90 transition">
                    Place Wholesale Order
                </button>
            </div>
        </form>
    </section>
</x-storefront-layout>
