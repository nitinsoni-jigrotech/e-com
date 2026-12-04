<x-admin-layout title="Products" header="Products & Parts">
    <x-slot:actions>
        <a href="{{ route('admin.products.create') }}" class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">+ Add Product</a>
    </x-slot:actions>

    <form method="GET" action="{{ route('admin.products.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        <x-admin.input label="Search (Name / Code / SKU)" name="q" :value="request('q')" placeholder="e.g. APL-13 or iPhone" />
        <x-admin.select label="Category" name="category_id" :options="$categories" :selected="request('category_id')" placeholder="All Categories" />
        <x-admin.select label="Quality Tier" name="quality_tier_id" :options="$tiers" :selected="request('quality_tier_id')" placeholder="All Tiers" />
        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 rounded-lg bg-secondary text-white text-sm font-medium">Filter</button>
            <a href="{{ route('admin.products.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-sm text-slate-600">Reset</a>
        </div>
    </form>

    <x-admin.table :headers="['Part', 'Code / SKU', 'Tier', 'Wholesale Qty', 'Price / Stock', 'Variants', 'Actions']">
        @forelse ($products as $product)
            <tr>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-3">
                        @if ($product->primaryImage)
                            <img src="{{ asset('storage/' . $product->primaryImage->path) }}" alt="{{ $product->name }}" class="h-10 w-10 rounded object-cover border border-slate-200">
                        @else
                            <div class="h-10 w-10 rounded bg-slate-100 flex items-center justify-center text-xs text-slate-400">IMG</div>
                        @endif
                        <div>
                            <div class="font-medium text-slate-900">{{ $product->name }}</div>
                            <div class="text-xs text-slate-500">{{ $product->category?->name }} &middot; {{ $product->device_models_count }} models</div>
                        </div>
                    </div>
                </td>
                <td class="px-4 py-3 font-mono text-xs">
                    <div class="text-slate-900">{{ $product->part_code }}</div>
                    <div class="text-slate-400">{{ $product->sku ?? 'Per-Variant' }}</div>
                </td>
                <td class="px-4 py-3">
                    @if ($product->qualityTier)
                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold text-white" style="background-color: {{ $product->qualityTier->badge_color }}">
                            {{ $product->qualityTier->badge_label }}
                        </span>
                    @endif
                </td>
                <td class="px-4 py-3 text-xs tabular-nums">
                    <div>Min: {{ $product->min_order_qty }} pcs</div>
                    <div class="text-slate-500">Max: {{ $product->max_order_qty ?? '—' }} / Step: {{ $product->qty_step ?? 1 }}</div>
                </td>
                <td class="px-4 py-3 tabular-nums">
                    <div class="font-medium">&#8377;{{ number_format((float) $product->price, 2) }}</div>
                    <div class="text-xs text-slate-500">{{ $product->has_variants ? 'See variants' : 'Stock: ' . $product->stock }}</div>
                </td>
                <td class="px-4 py-3 tabular-nums">{{ $product->has_variants ? $product->variants_count . ' variants' : 'Simple' }}</td>
                <td class="px-4 py-3 whitespace-nowrap space-x-2">
                    <a href="{{ route('admin.products.edit', $product) }}" class="text-primary hover:underline font-medium">Edit</a>
                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="inline" onsubmit="return confirm('Delete this product?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-600 hover:underline font-medium">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">No products found.</td></tr>
        @endforelse
    </x-admin.table>

    {{ $products->links() }}
</x-admin-layout>
