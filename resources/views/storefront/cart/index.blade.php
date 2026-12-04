<x-storefront-layout title="Wholesale Cart">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <h1 class="text-2xl sm:text-3xl font-bold text-secondary">Wholesale Order Cart</h1>

        @if ($summary['items']->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-4">
                <p class="text-slate-600">Your wholesale cart is currently empty.</p>
                <a href="{{ route('brands.index') }}" class="inline-flex px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-semibold hover:opacity-90">
                    Browse Parts by Brand &rarr;
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-8 space-y-4">
                    @foreach ($summary['items'] as $item)
                        @php
                            $product = $item->product;
                            $variant = $item->variant;
                            $unitPrice = $variant ? (float) $variant->price : (float) $product->price;
                            $lineTotal = round($unitPrice * $item->qty, 2);
                            $step = $product->effectiveQtyStep();
                        @endphp
                        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
                            <div class="space-y-1 min-w-0">
                                <a href="{{ route('products.show', $product) }}" class="font-bold text-secondary hover:text-primary">
                                    {{ $product->name }}
                                </a>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                    @if ($variant)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">{{ $variant->label }}</span>
                                        <span class="font-mono">SKU: {{ $variant->sku }}</span>
                                    @else
                                        <span class="font-mono">SKU: {{ $product->sku ?? $product->part_code }}</span>
                                    @endif
                                    <span>&middot; Min: {{ $product->min_order_qty }} pcs</span>
                                    @if ($product->max_order_qty)
                                        <span>&middot; Max: {{ $product->max_order_qty }} pcs</span>
                                    @endif
                                    @if ($step > 1)
                                        <span>&middot; Step: {{ $step }}</span>
                                    @endif
                                </div>
                                <div class="text-sm font-semibold text-slate-700 tabular-nums">
                                    &#8377;{{ number_format($unitPrice, 2) }} / pc
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 shrink-0">
                                <form method="POST" action="{{ route('cart.items.update', $item) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number"
                                           name="qty"
                                           value="{{ $item->qty }}"
                                           min="{{ $product->min_order_qty }}"
                                           @if ($product->max_order_qty) max="{{ $product->max_order_qty }}" @endif
                                           step="{{ $step }}"
                                           class="w-24 rounded-lg border-slate-300 text-sm tabular-nums focus:border-primary focus:ring-primary">
                                    <button type="submit" class="px-3 py-2 rounded-lg bg-secondary text-white text-xs font-semibold hover:opacity-90">
                                        Update
                                    </button>
                                </form>

                                <div class="w-24 text-right font-bold text-secondary tabular-nums">
                                    &#8377;{{ number_format($lineTotal, 2) }}
                                </div>

                                <form method="POST" action="{{ route('cart.items.destroy', $item) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="lg:col-span-4 space-y-4">
                    {{-- Coupon Box --}}
                    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                        <h2 class="text-sm font-bold text-secondary uppercase tracking-wider">Wholesale Coupon</h2>
                        @if ($summary['coupon'])
                            <div class="flex items-center justify-between gap-2 rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs text-emerald-800">
                                <span>Applied: <strong class="font-mono">{{ $summary['coupon']->code }}</strong></span>
                                <form method="POST" action="{{ route('cart.coupon.remove') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 font-semibold hover:underline">Remove</button>
                                </form>
                            </div>
                        @else
                            <form method="POST" action="{{ route('cart.coupon.apply') }}" class="flex gap-2">
                                @csrf
                                <input type="text" name="code" value="{{ old('code') }}" placeholder="Enter code (e.g. B2B500)" required class="flex-1 rounded-lg border-slate-300 text-sm uppercase font-mono focus:border-primary focus:ring-primary">
                                <button type="submit" class="px-4 py-2 rounded-lg bg-secondary text-white text-xs font-semibold hover:opacity-90">Apply</button>
                            </form>
                            @if ($summary['coupon_error'])
                                <p class="text-xs text-rose-600">{{ $summary['coupon_error'] }}</p>
                            @endif
                        @endif
                    </div>

                    {{-- Order Summary --}}
                    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                        <h2 class="text-base font-bold text-secondary">Order Summary</h2>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-slate-600">Subtotal</span>
                                <span class="font-semibold tabular-nums">&#8377;{{ number_format($summary['subtotal'], 2) }}</span>
                            </div>
                            @if ($summary['discount'] > 0)
                                <div class="flex justify-between text-emerald-700">
                                    <span>Discount ({{ $summary['coupon']?->code }})</span>
                                    <span class="font-semibold tabular-nums">-&#8377;{{ number_format($summary['discount'], 2) }}</span>
                                </div>
                            @endif
                            <div class="border-t border-slate-200 pt-2 flex justify-between text-base font-extrabold text-secondary">
                                <span>Total</span>
                                <span class="tabular-nums">&#8377;{{ number_format($summary['total'], 2) }}</span>
                            </div>
                        </div>

                        <a href="{{ route('checkout.show') }}" class="block w-full text-center py-3 rounded-xl bg-primary text-white text-sm font-bold hover:opacity-90 transition">
                            Proceed to Checkout &rarr;
                        </a>
                        <p class="text-[11px] text-slate-500 text-center">No online payment required. Confirm order via WhatsApp after checkout.</p>
                    </div>
                </div>
            </div>
        @endif
    </section>
</x-storefront-layout>
