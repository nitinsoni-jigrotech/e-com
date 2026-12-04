<x-storefront-layout title="My Orders">
    <section class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <h1 class="text-2xl font-bold text-secondary">My Wholesale Orders</h1>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm text-left">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Order #</th>
                        <th class="px-4 py-3">Items</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Payment</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($orders as $order)
                        <tr>
                            <td class="px-4 py-3 font-mono font-semibold text-primary">{{ $order->order_number }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ $order->items_count }}</td>
                            <td class="px-4 py-3 font-semibold tabular-nums">&#8377;{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td class="px-4 py-3 capitalize font-medium">{{ $order->status }}</td>
                            <td class="px-4 py-3 uppercase text-xs font-semibold {{ $order->payment_status === 'paid' ? 'text-emerald-700' : 'text-rose-600' }}">{{ $order->payment_status }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $order->created_at?->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('account.orders.show', $order) }}" class="text-primary font-semibold hover:underline text-xs">View &rarr;</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">You have not placed any orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $orders->links() }}
    </section>
</x-storefront-layout>
