<x-admin-layout :title="'Order ' . $order->order_number" :header="'Order ' . $order->order_number">
    <x-slot:actions>
        <a href="{{ $whatsAppUpdateUrl }}" target="_blank" rel="noopener noreferrer"
           class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700">
            Send update on WhatsApp
        </a>
        <a href="{{ route('admin.orders.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Back</a>
    </x-slot:actions>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-3">
                <h2 class="text-base font-semibold text-slate-900">Buyer & Shipping Details</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div><span class="text-slate-500">Customer:</span> <span class="font-medium">{{ $order->customer_name }}</span></div>
                    <div><span class="text-slate-500">Phone:</span> <span class="font-medium">{{ $order->customer_phone }}</span></div>
                    <div><span class="text-slate-500">Shop Name:</span> <span class="font-medium">{{ $order->shop_name }}</span></div>
                    <div><span class="text-slate-500">GST Number:</span> <span class="font-mono">{{ $order->gst_number ?? 'N/A' }}</span></div>
                    <div class="sm:col-span-2"><span class="text-slate-500">Address:</span> {{ $order->shipping_address }}</div>
                    @if ($order->customer_note)
                        <div class="sm:col-span-2"><span class="text-slate-500">Customer Note:</span> {{ $order->customer_note }}</div>
                    @endif
                </div>
            </div>

            <x-admin.table :headers="['Part / Variant', 'SKU', 'Tier', 'Unit Price', 'Qty', 'Line Total']">
                @foreach ($order->items as $item)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900">{{ $item->product_name }}</div>
                            @if ($item->variant_label)
                                <div class="text-xs text-slate-500">{{ $item->variant_label }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $item->sku }}</td>
                        <td class="px-4 py-3 text-xs">{{ $item->quality_tier_name }}</td>
                        <td class="px-4 py-3 tabular-nums">&#8377;{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $item->qty }}</td>
                        <td class="px-4 py-3 tabular-nums font-medium">&#8377;{{ number_format((float) $item->line_total, 2) }}</td>
                    </tr>
                @endforeach
                <tr class="bg-slate-50 font-medium">
                    <td colspan="5" class="px-4 py-2 text-right">Subtotal</td>
                    <td class="px-4 py-2 tabular-nums">&#8377;{{ number_format((float) $order->subtotal, 2) }}</td>
                </tr>
                @if ((float) $order->discount_amount > 0)
                    <tr class="bg-slate-50 text-emerald-700">
                        <td colspan="5" class="px-4 py-2 text-right">Coupon ({{ $order->coupon_code }})</td>
                        <td class="px-4 py-2 tabular-nums">-&#8377;{{ number_format((float) $order->discount_amount, 2) }}</td>
                    </tr>
                @endif
                <tr class="bg-slate-100 font-bold text-slate-900">
                    <td colspan="5" class="px-4 py-3 text-right">Total Amount</td>
                    <td class="px-4 py-3 tabular-nums">&#8377;{{ number_format((float) $order->total_amount, 2) }}</td>
                </tr>
            </x-admin.table>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-3">
                <h2 class="text-base font-semibold text-slate-900">Status History</h2>
                <div class="space-y-2 text-sm">
                    @forelse ($order->statusLogs as $log)
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                            <div>
                                <span class="font-medium capitalize">{{ $log->from_status ?? 'new' }}</span>
                                &rarr;
                                <span class="font-semibold capitalize text-primary">{{ $log->to_status }}</span>
                                @if ($log->note)
                                    <span class="text-slate-500">({{ $log->note }})</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ $log->changedByUser?->name ?? 'System' }} &middot; {{ $log->created_at?->format('d M Y, H:i') }}
                            </div>
                        </div>
                    @empty
                        <p class="text-slate-500">No status logs recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Order Status</h2>
                <p class="text-sm text-slate-600">Current: <span class="font-semibold uppercase text-slate-900">{{ $order->status }}</span></p>

                @if (! empty($allowedNextStatuses))
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-3">
                        @csrf @method('PATCH')
                        @php
                            $statusOptions = collect($allowedNextStatuses)->mapWithKeys(fn ($s) => [$s => ucfirst($s)])->all();
                        @endphp
                        <x-admin.select label="Transition To" name="status" :options="$statusOptions" required />
                        <x-admin.textarea label="Status Note (Optional)" name="note" rows="2" placeholder="Dispatch LR number or cancel reason..." />
                        <button type="submit" class="w-full py-2.5 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">Update Status</button>
                    </form>
                @else
                    <p class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-lg p-3">
                        This order is in a terminal state ({{ strtoupper($order->status) }}) and cannot transition further.
                    </p>
                @endif
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Manual Payment Tracking</h2>
                <form method="POST" action="{{ route('admin.orders.payment', $order) }}" class="space-y-3">
                    @csrf @method('PATCH')
                    <x-admin.select label="Payment Status" name="payment_status" :options="['unpaid' => 'Unpaid', 'paid' => 'Paid']" :selected="$order->payment_status" required />
                    <x-admin.textarea label="Payment Note" name="payment_note" rows="3" :value="$order->payment_note" placeholder="UTR / Bank ref / Cash received..." />
                    <button type="submit" class="w-full py-2.5 rounded-lg bg-secondary text-white text-sm font-medium hover:opacity-90">Save Payment Info</button>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
