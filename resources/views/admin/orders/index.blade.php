<x-admin-layout title="Orders" header="Wholesale Orders">
    <form method="GET" action="{{ route('admin.orders.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        <x-admin.input label="Search (Order #, Phone, Shop)" name="q" :value="request('q')" placeholder="ORD- or 98..." />
        <x-admin.select label="Order Status" name="status" :options="['pending' => 'Pending', 'confirmed' => 'Confirmed', 'dispatched' => 'Dispatched', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled']" :selected="request('status')" placeholder="All Statuses" />
        <x-admin.select label="Payment Status" name="payment_status" :options="['unpaid' => 'Unpaid', 'paid' => 'Paid']" :selected="request('payment_status')" placeholder="All Payments" />
        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 rounded-lg bg-secondary text-white text-sm font-medium">Filter</button>
            <a href="{{ route('admin.orders.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-sm text-slate-600">Reset</a>
        </div>
    </form>

    <x-admin.table :headers="['Order #', 'Customer / Shop', 'Items', 'Total', 'Order Status', 'Payment', 'Date', 'Action']">
        @forelse ($orders as $order)
            <tr>
                <td class="px-4 py-3 font-medium">
                    <a href="{{ route('admin.orders.show', $order) }}" class="text-primary hover:underline">{{ $order->order_number }}</a>
                </td>
                <td class="px-4 py-3">
                    <div class="font-medium text-slate-900">{{ $order->shop_name }}</div>
                    <div class="text-xs text-slate-500">{{ $order->customer_name }} &middot; {{ $order->customer_phone }}</div>
                </td>
                <td class="px-4 py-3 tabular-nums">{{ $order->items_count }}</td>
                <td class="px-4 py-3 tabular-nums font-medium">&#8377;{{ number_format((float) $order->total_amount, 2) }}</td>
                <td class="px-4 py-3 capitalize font-medium">{{ $order->status }}</td>
                <td class="px-4 py-3">
                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                        {{ strtoupper($order->payment_status) }}
                    </span>
                </td>
                <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $order->created_at?->format('d M Y, H:i') }}</td>
                <td class="px-4 py-3">
                    <a href="{{ route('admin.orders.show', $order) }}" class="text-primary hover:underline font-medium text-xs">Manage &rarr;</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">No orders found.</td></tr>
        @endforelse
    </x-admin.table>

    {{ $orders->links() }}
</x-admin-layout>
