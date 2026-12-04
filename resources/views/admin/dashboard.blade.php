<x-admin-layout title="Dashboard" header="Admin Dashboard">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Pending Orders</p>
            <p class="mt-2 text-3xl font-bold text-amber-600 tabular-nums">{{ $pendingOrdersCount }}</p>
            <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="mt-2 inline-block text-xs font-medium text-primary hover:underline">View pending orders &rarr;</a>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Unpaid Order Volume</p>
            <p class="mt-2 text-3xl font-bold text-rose-600 tabular-nums">&#8377;{{ number_format($unpaidOrdersTotal, 2) }}</p>
            <a href="{{ route('admin.orders.index', ['payment_status' => 'unpaid']) }}" class="mt-2 inline-block text-xs font-medium text-primary hover:underline">Review unpaid &rarr;</a>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Orders</p>
            <p class="mt-2 text-3xl font-bold text-slate-900 tabular-nums">{{ $totalOrdersCount }}</p>
            <a href="{{ route('admin.orders.index') }}" class="mt-2 inline-block text-xs font-medium text-primary hover:underline">All orders &rarr;</a>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Active Products</p>
            <p class="mt-2 text-3xl font-bold text-emerald-600 tabular-nums">{{ $activeProductsCount }}</p>
            <a href="{{ route('admin.products.index') }}" class="mt-2 inline-block text-xs font-medium text-primary hover:underline">Manage catalog &rarr;</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Low Stock Alerts (&le; 10)</h2>
                <a href="{{ route('admin.inventory.index', ['filter' => 'low']) }}" class="text-xs font-medium text-primary hover:underline">Quick Update Inventory</a>
            </div>
            <x-admin.table :headers="['Item', 'SKU', 'Stock', 'Action']">
                @forelse ($lowStockProducts as $item)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $item->name }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $item->sku ?? $item->part_code }}</td>
                        <td class="px-4 py-3 tabular-nums">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold {{ $item->stock === 0 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $item->stock }}
                            </span>
                        </td>
                        <td class="px-4 py-3"><a href="{{ route('admin.products.edit', $item) }}" class="text-primary hover:underline text-xs font-medium">Edit</a></td>
                    </tr>
                @empty
                @endforelse
                @foreach ($lowStockVariants as $variant)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $variant->product?->name }} ({{ $variant->label }})</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $variant->sku }}</td>
                        <td class="px-4 py-3 tabular-nums">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold {{ $variant->stock === 0 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $variant->stock }}
                            </span>
                        </td>
                        <td class="px-4 py-3"><a href="{{ route('admin.products.edit', $variant->product_id) }}" class="text-primary hover:underline text-xs font-medium">Edit</a></td>
                    </tr>
                @endforeach
                @if ($lowStockProducts->isEmpty() && $lowStockVariants->isEmpty())
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-slate-500">All SKUs are sufficiently stocked.</td>
                    </tr>
                @endif
            </x-admin.table>
        </div>

        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Recent Orders</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-medium text-primary hover:underline">View all</a>
            </div>
            <x-admin.table :headers="['Order #', 'Shop / Customer', 'Total', 'Status', 'Payment']">
                @forelse ($recentOrders as $order)
                    <tr>
                        <td class="px-4 py-3 font-medium">
                            <a href="{{ route('admin.orders.show', $order) }}" class="text-primary hover:underline">{{ $order->order_number }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $order->shop_name }}<div class="text-xs text-slate-500">{{ $order->customer_phone }}</div></td>
                        <td class="px-4 py-3 tabular-nums font-medium">&#8377;{{ number_format((float) $order->total_amount, 2) }}</td>
                        <td class="px-4 py-3 capitalize">{{ $order->status }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ strtoupper($order->payment_status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">No orders placed yet.</td>
                    </tr>
                @endforelse
            </x-admin.table>
        </div>
    </div>
</x-admin-layout>
