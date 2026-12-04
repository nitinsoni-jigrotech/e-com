<x-admin-layout title="Inventory" header="Quick Inventory Update">
    <form method="GET" action="{{ route('admin.inventory.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[220px]">
            <x-admin.input label="Search SKU / Part Code / Name" name="q" :value="$search" placeholder="Search..." />
        </div>
        <div class="w-48">
            <x-admin.select label="Stock Filter" name="filter" :options="['low' => 'Low Stock (<= 10)', 'out' => 'Out of Stock (0)']" :selected="$filter" placeholder="All Stock Levels" />
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-secondary text-white text-sm font-medium">Filter</button>
        <a href="{{ route('admin.inventory.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-sm text-slate-600">Reset</a>
    </form>

    <x-admin.table :headers="['Product / Variant', 'SKU / Code', 'Price (INR)', 'Stock', 'Quick Save']">
        @forelse ($products as $product)
            @if (! $product->has_variants)
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-900">{{ $product->name }}</td>
                    <td class="px-4 py-3 font-mono text-xs">{{ $product->sku ?? $product->part_code }}</td>
                    <td colspan="3" class="px-4 py-2">
                        <form method="POST" action="{{ route('admin.inventory.update', $product) }}" class="flex flex-wrap items-center gap-2">
                            @csrf @method('PATCH')
                            <input type="number" step="0.01" min="0" name="price" value="{{ $product->price }}" class="w-32 rounded-lg border-slate-300 text-sm tabular-nums">
                            <input type="number" min="0" name="stock" value="{{ $product->stock }}" class="w-24 rounded-lg border-slate-300 text-sm tabular-nums">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-primary text-white text-xs font-medium hover:opacity-90">Save</button>
                        </form>
                    </td>
                </tr>
            @else
                @foreach ($product->variants as $variant)
                    <tr>
                        <td class="px-4 py-3">
                            <span class="font-medium text-slate-900">{{ $product->name }}</span>
                            <span class="ml-1 text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $variant->label }}</span>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $variant->sku }}</td>
                        <td colspan="3" class="px-4 py-2">
                            <form method="POST" action="{{ route('admin.inventory.update', $product) }}" class="flex flex-wrap items-center gap-2">
                                @csrf @method('PATCH')
                                <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                                <input type="number" step="0.01" min="0" name="price" value="{{ $variant->price }}" class="w-32 rounded-lg border-slate-300 text-sm tabular-nums">
                                <input type="number" min="0" name="stock" value="{{ $variant->stock }}" class="w-24 rounded-lg border-slate-300 text-sm tabular-nums">
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-primary text-white text-xs font-medium hover:opacity-90">Save</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            @endif
        @empty
            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No inventory items found.</td></tr>
        @endforelse
    </x-admin.table>

    {{ $products->links() }}
</x-admin-layout>
