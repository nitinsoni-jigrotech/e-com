@props(['product'])

@php
    $activeVariants = $product->has_variants ? $product->variants->where('is_active', true) : collect();
    $displayPrice = $product->has_variants && $activeVariants->isNotEmpty()
        ? (float) $activeVariants->min('price')
        : (float) $product->price;
    $totalStock = $product->has_variants
        ? (int) $activeVariants->sum('stock')
        : (int) $product->stock;
    $imagePath = $product->primaryImage?->path;
@endphp

<div class="group bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-md hover:border-primary/40 transition flex flex-col">
    <a href="{{ route('products.show', $product) }}" class="relative aspect-[4/3] bg-slate-100 flex items-center justify-center overflow-hidden">
        @if ($imagePath && file_exists(public_path('storage/' . $imagePath)))
            <img src="{{ asset('storage/' . $imagePath) }}"
                 alt="{{ $product->name }}"
                 class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
        @else
            <div class="flex flex-col items-center justify-center text-slate-400 p-4 text-center">
                <svg class="w-10 h-10 mb-1.5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
                <span class="text-[11px] font-mono text-slate-400">{{ $product->part_code }}</span>
            </div>
        @endif

        @if ($product->qualityTier)
            <div class="absolute top-2.5 left-2.5">
                <x-storefront.tier-badge :tier="$product->qualityTier" />
            </div>
        @endif
    </a>

    <div class="p-4 flex-1 flex flex-col justify-between gap-3">
        <div class="space-y-1">
            <div class="text-[11px] font-mono text-slate-500 uppercase">{{ $product->part_code }}</div>
            <a href="{{ route('products.show', $product) }}" class="block font-semibold text-sm text-secondary group-hover:text-primary line-clamp-2">
                {{ $product->name }}
            </a>
            @if ($product->category)
                <div class="text-xs text-slate-500">{{ $product->category->name }}</div>
            @endif
        </div>

        <div class="space-y-2.5 pt-2 border-t border-slate-100">
            <div class="flex items-baseline justify-between gap-2">
                <div class="text-lg font-bold text-secondary tabular-nums">
                    @if ($product->has_variants && $activeVariants->count() > 1)
                        <span class="text-xs font-normal text-slate-500">From</span>
                    @endif
                    &#8377;{{ number_format($displayPrice, 2) }}
                </div>
                <span class="text-[11px] font-semibold {{ $totalStock > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                    {{ $totalStock > 0 ? 'In Stock' : 'Out of Stock' }}
                </span>
            </div>

            <div class="flex items-center justify-between gap-2 text-xs text-slate-600">
                <span class="px-2 py-0.5 rounded bg-slate-100 font-medium tabular-nums">Min order: {{ $product->min_order_qty }} pcs</span>
                @if ($product->qty_step && $product->qty_step > 1)
                    <span class="text-slate-400">Step: {{ $product->qty_step }}</span>
                @endif
            </div>

            @if ($product->has_variants || $totalStock < $product->min_order_qty)
                <a href="{{ route('products.show', $product) }}"
                   class="block w-full text-center py-2 rounded-lg bg-secondary text-white text-xs font-semibold hover:bg-primary transition">
                    {{ $product->has_variants ? 'Select Options' : 'View Part' }}
                </a>
            @else
                <form method="POST" action="{{ url('/cart/items') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="qty" value="{{ $product->min_order_qty }}">
                    <button type="submit" class="w-full py-2 rounded-lg bg-primary text-white text-xs font-semibold hover:opacity-90 transition">
                        Add {{ $product->min_order_qty }} pcs to Cart
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
