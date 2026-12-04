<x-admin-layout title="Coupons" header="Wholesale Coupons & Offers">
    <x-slot:actions>
        <a href="{{ route('admin.coupons.create') }}" class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">+ Add Coupon</a>
    </x-slot:actions>

    <x-admin.table :headers="['Code', 'Discount', 'Min Order', 'Usage', 'Validity', 'Status', 'Actions']">
        @forelse ($coupons as $coupon)
            <tr>
                <td class="px-4 py-3 font-mono font-semibold text-slate-900">{{ $coupon->code }}</td>
                <td class="px-4 py-3 tabular-nums">
                    {{ $coupon->type === 'percent' ? $coupon->value . '%' : '₹' . number_format((float) $coupon->value, 2) }}
                    @if ($coupon->max_discount)
                        <span class="text-xs text-slate-500">(max ₹{{ number_format((float) $coupon->max_discount, 0) }})</span>
                    @endif
                </td>
                <td class="px-4 py-3 tabular-nums">&#8377;{{ number_format((float) $coupon->min_order_amount, 2) }}</td>
                <td class="px-4 py-3 tabular-nums">{{ $coupon->used_count }} / {{ $coupon->usage_limit ?? '∞' }}</td>
                <td class="px-4 py-3 text-xs text-slate-500">
                    {{ $coupon->starts_at?->format('d M Y') ?? 'Any' }} &rarr; {{ $coupon->ends_at?->format('d M Y') ?? 'No expiry' }}
                </td>
                <td class="px-4 py-3">{{ $coupon->is_active ? 'Active' : 'Inactive' }}</td>
                <td class="px-4 py-3 whitespace-nowrap space-x-2">
                    <a href="{{ route('admin.coupons.edit', $coupon) }}" class="text-primary hover:underline font-medium">Edit</a>
                    <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" class="inline" onsubmit="return confirm('Delete this coupon?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-rose-600 hover:underline font-medium">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">No coupons found.</td></tr>
        @endforelse
    </x-admin.table>

    {{ $coupons->links() }}
</x-admin-layout>
