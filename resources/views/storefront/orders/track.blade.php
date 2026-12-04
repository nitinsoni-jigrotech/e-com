<x-storefront-layout title="Track Order Status">
    <section class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-4">
            <h1 class="text-2xl font-bold text-secondary">Track Your Wholesale Order</h1>
            <p class="text-sm text-slate-600">Enter your Order Number and registered phone number to check live order &amp; payment status.</p>

            <form method="POST" action="{{ route('orders.track.lookup') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Order Number</label>
                    <input type="text" name="order_number" value="{{ old('order_number', $order?->order_number) }}" placeholder="ORD-YYYYMMDD-XXXXXX" required class="w-full rounded-lg border-slate-300 text-sm uppercase font-mono focus:border-primary focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Phone Number</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="10-digit mobile" required class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                </div>
                <button type="submit" class="py-2.5 px-5 rounded-lg bg-primary text-white text-sm font-semibold hover:opacity-90">Check Status</button>
            </form>
        </div>

        @if ($order)
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <div class="text-xs text-slate-500">Order Number</div>
                        <div class="font-mono font-bold text-lg text-secondary">{{ $order->order_number }}</div>
                    </div>
                    <div class="flex items-center gap-3 text-xs font-bold uppercase">
                        <span class="px-3 py-1 rounded-full bg-primary/10 text-primary">{{ $order->status }}</span>
                        <span class="px-3 py-1 rounded-full {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $order->payment_status }}</span>
                    </div>
                </div>

                <div class="space-y-2 text-sm">
                    <h2 class="font-semibold text-secondary">Status History</h2>
                    @foreach ($order->statusLogs as $log)
                        <div class="flex justify-between text-xs sm:text-sm border-b border-slate-100 pb-2">
                            <span class="capitalize font-medium">{{ $log->to_status }} @if ($log->note) — <span class="text-slate-500">{{ $log->note }}</span> @endif</span>
                            <span class="text-slate-500">{{ $log->created_at?->format('d M Y, H:i') }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="pt-2 text-sm flex justify-between font-bold text-secondary">
                    <span>Order Total ({{ $order->items->sum('qty') }} pcs)</span>
                    <span class="tabular-nums">&#8377;{{ number_format((float) $order->total_amount, 2) }}</span>
                </div>
            </div>
        @endif
    </section>
</x-storefront-layout>
