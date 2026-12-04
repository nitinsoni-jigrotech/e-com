<x-storefront-layout :title="'Order ' . $order->order_number">
    <section class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('account.orders.index') }}" class="text-xs text-primary hover:underline">&larr; Back to My Orders</a>
                <h1 class="text-2xl font-bold text-secondary mt-1">Order {{ $order->order_number }}</h1>
            </div>
            <a href="{{ $whatsAppOrderUrl }}" target="_blank" rel="noopener noreferrer"
               class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                Send order on WhatsApp
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap gap-6 text-sm border-b border-slate-100 pb-4">
                <div>Status: <strong class="uppercase text-primary">{{ $order->status }}</strong></div>
                <div>Payment: <strong class="uppercase {{ $order->payment_status === 'paid' ? 'text-emerald-700' : 'text-rose-600' }}">{{ $order->payment_status }}</strong></div>
                <div>Total: <strong class="tabular-nums">&#8377;{{ number_format((float) $order->total_amount, 2) }}</strong></div>
            </div>

            <div class="divide-y divide-slate-100 text-sm">
                @foreach ($order->items as $item)
                    <div class="py-2.5 flex justify-between">
                        <div>
                            <div class="font-semibold">{{ $item->product_name }}</div>
                            <div class="text-xs text-slate-500">{{ $item->variant_label ? $item->variant_label . ' · ' : '' }}Qty: {{ $item->qty }} &times; &#8377;{{ number_format((float) $item->unit_price, 2) }}</div>
                        </div>
                        <div class="font-bold tabular-nums">&#8377;{{ number_format((float) $item->line_total, 2) }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
            <h2 class="text-base font-bold text-secondary">Status Timeline</h2>
            <div class="space-y-2 text-sm">
                @foreach ($order->statusLogs as $log)
                    <div class="flex justify-between border-b border-slate-100 pb-2">
                        <div>
                            <span class="capitalize font-semibold">{{ $log->to_status }}</span>
                            @if ($log->note) <span class="text-slate-500">({{ $log->note }})</span> @endif
                        </div>
                        <span class="text-xs text-slate-500">{{ $log->created_at?->format('d M Y, H:i') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</x-storefront-layout>
