<x-storefront-layout title="My Account">
    <section class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-primary">Wholesale Buyer Account</p>
                <h1 class="text-2xl sm:text-3xl font-bold text-secondary mt-1">Welcome, {{ $user->name }}!</h1>
                <p class="text-sm text-slate-600 mt-1">
                    {{ $user->shop_name ?: 'B2B Account' }}
                    @if ($user->phone) &middot; {{ $user->phone }} @endif
                    @if ($user->gst_number) &middot; GST: <span class="font-mono">{{ $user->gst_number }}</span> @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('profile.edit') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Edit Profile
                </a>
                <a href="{{ route('account.orders.index') }}" class="px-4 py-2 rounded-xl bg-primary text-white text-sm font-semibold hover:opacity-90">
                    All Orders
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-50 text-rose-700 text-sm font-semibold hover:bg-rose-100">
                        Logout
                    </button>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-base font-bold text-secondary">Recent Wholesale Orders</h2>
                <a href="{{ route('account.orders.index') }}" class="text-xs font-semibold text-primary hover:underline">View All &rarr;</a>
            </div>

            <div class="overflow-x-auto">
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
                        @forelse ($recentOrders as $order)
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
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                                    No orders placed yet. <a href="{{ route('brands.index') }}" class="text-primary font-semibold hover:underline">Browse spare parts &rarr;</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</x-storefront-layout>
