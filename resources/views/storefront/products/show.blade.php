@php
    $firstRealImage = $product->images->first(fn ($img) => file_exists(public_path('storage/' . $img->path)));
    $initialImages = $product->images
        ->filter(fn ($img) => file_exists(public_path('storage/' . $img->path)))
        ->map(fn ($img) => ['id' => $img->id, 'url' => asset('storage/' . $img->path), 'alt' => $img->alt_text ?: $product->name])
        ->values()
        ->all();
    $step = $product->effectiveQtyStep();
    $minQty = max(1, (int) $product->min_order_qty);
    $maxQty = $product->max_order_qty ? (int) $product->max_order_qty : null;
@endphp

<x-storefront-layout :title="$product->name">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <nav class="text-xs text-slate-500 flex flex-wrap items-center gap-1.5">
            <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
            @if ($product->category)
                <span>&gt;</span>
                <span>{{ $product->category->name }}</span>
            @endif
            <span>&gt;</span>
            <span class="text-slate-800 font-semibold">{{ $product->name }}</span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Image Gallery --}}
            <div x-data="{
                    images: @js($initialImages),
                    activeIndex: 0,
                    get activeImage() { return this.images[this.activeIndex] || null; }
                }"
                 class="lg:col-span-5 space-y-3">
                <div class="aspect-square rounded-2xl border border-slate-200 bg-white overflow-hidden flex items-center justify-center">
                    <template x-if="activeImage">
                        <img :src="activeImage.url" :alt="activeImage.alt" class="h-full w-full object-contain p-4">
                    </template>
                    <template x-if="!activeImage">
                        <div class="text-center text-slate-400 p-8">
                            <svg class="w-16 h-16 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                            <div class="font-mono text-sm">{{ $product->part_code }}</div>
                        </div>
                    </template>
                </div>

                <template x-if="images.length > 1">
                    <div class="grid grid-cols-5 gap-2">
                        <template x-for="(img, idx) in images" :key="img.id">
                            <button type="button" @click="activeIndex = idx"
                                    :class="activeIndex === idx ? 'border-primary ring-2 ring-primary/20' : 'border-slate-200'"
                                    class="aspect-square rounded-lg border bg-white overflow-hidden p-1">
                                <img :src="img.url" :alt="img.alt" class="h-full w-full object-cover rounded">
                            </button>
                        </template>
                    </div>
                </template>
            </div>

            {{-- Details, Variants & Wholesale Qty --}}
            <div x-data="{
                    hasVariants: @js((bool) $product->has_variants),
                    variants: @js($variantPayload),
                    groups: @js($attributeGroups),
                    selectedValues: {},
                    basePrice: @js((float) $product->price),
                    baseStock: @js((int) $product->stock),
                    baseSku: @js($product->sku ?? $product->part_code),
                    minQty: @js($minQty),
                    maxQty: @js($maxQty),
                    step: @js($step),
                    qty: @js($minQty),
                    init() {
                        if (this.hasVariants && this.variants.length > 0) {
                            const firstAvailable = this.variants.find(v => v.stock >= this.minQty) || this.variants[0];
                            this.groups.forEach((g) => {
                                const match = g.values.find(val => firstAvailable.value_ids.includes(val.id));
                                if (match) {
                                    this.selectedValues[g.id] = match.id;
                                }
                            });
                        }
                    },
                    get activeVariant() {
                        if (!this.hasVariants) return null;
                        const picked = Object.values(this.selectedValues).map(Number);
                        if (picked.length !== this.groups.length) return null;
                        return this.variants.find(v => picked.every(id => v.value_ids.includes(id)) && v.value_ids.length === picked.length) || null;
                    },
                    get currentPrice() {
                        return this.activeVariant ? this.activeVariant.price : this.basePrice;
                    },
                    get currentStock() {
                        if (this.hasVariants) {
                            return this.activeVariant ? this.activeVariant.stock : 0;
                        }
                        return this.baseStock;
                    },
                    get currentSku() {
                        return this.activeVariant ? this.activeVariant.sku : this.baseSku;
                    },
                    get canPurchase() {
                        if (this.hasVariants && !this.activeVariant) return false;
                        return this.currentStock >= this.qty && this.qty >= this.minQty;
                    },
                    isValueValid(groupId, valId) {
                        const test = { ...this.selectedValues, [groupId]: valId };
                        return this.variants.some(v => Object.entries(test).every(([gId, vId]) => v.value_ids.includes(Number(vId))));
                    },
                    selectValue(groupId, valId) {
                        this.selectedValues = { ...this.selectedValues, [groupId]: valId };
                        this.clampQty();
                    },
                    decrement() {
                        this.qty = Math.max(this.minQty, this.qty - this.step);
                    },
                    increment() {
                        let next = this.qty + this.step;
                        if (this.maxQty !== null) next = Math.min(this.maxQty, next);
                        if (this.currentStock > 0) next = Math.min(this.currentStock, next);
                        if (next >= this.minQty) this.qty = next;
                    },
                    clampQty() {
                        let q = parseInt(this.qty, 10);
                        if (isNaN(q) || q < this.minQty) q = this.minQty;
                        if (this.maxQty !== null && q > this.maxQty) q = this.maxQty;
                        const rem = (q - this.minQty) % this.step;
                        if (rem !== 0) q = q - rem;
                        this.qty = Math.max(this.minQty, q);
                    },
                    formatPrice(val) {
                        return Number(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    }
                }"
                 class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-6">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-storefront.tier-badge :tier="$product->qualityTier" />
                        <span class="text-xs font-mono px-2.5 py-0.5 rounded bg-slate-100 text-slate-700">
                            Part Code: {{ $product->part_code }}
                        </span>
                        <span class="text-xs font-mono text-slate-500">
                            SKU: <span x-text="currentSku"></span>
                        </span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-secondary">{{ $product->name }}</h1>
                </div>

                {{-- Price & Stock --}}
                <div class="flex flex-wrap items-baseline justify-between gap-4 border-y border-slate-100 py-4">
                    <div>
                        <div class="text-3xl font-extrabold text-secondary tabular-nums">
                            &#8377;<span x-text="formatPrice(currentPrice)"></span>
                            <span class="text-xs font-normal text-slate-500">/ pc</span>
                        </div>
                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                            <span class="px-2.5 py-0.5 rounded-full bg-primary/10 text-primary font-semibold">
                                Min order: {{ $minQty }} pcs
                            </span>
                            @if ($maxQty)
                                <span class="text-slate-500">Max: {{ $maxQty }} pcs</span>
                            @endif
                            @if ($step > 1)
                                <span class="text-slate-500">Pack step: {{ $step }} pcs</span>
                            @endif
                        </div>
                    </div>

                    <div>
                        <span x-show="currentStock >= minQty" class="inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                            In Stock (<span x-text="currentStock"></span> pcs)
                        </span>
                        <span x-show="currentStock < minQty" x-cloak class="inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">
                            Out of Stock
                        </span>
                    </div>
                </div>

                {{-- Quality Tier Warranty Box --}}
                @if ($product->qualityTier)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 flex items-start gap-3">
                        <span class="inline-flex h-7 w-7 rounded-full items-center justify-center text-white text-xs font-bold shrink-0" style="background-color: {{ $product->qualityTier->badge_color }}">✓</span>
                        <div class="text-sm">
                            <div class="font-semibold text-secondary">{{ $product->qualityTier->name }} Warranty</div>
                            <p class="text-slate-600 text-xs sm:text-sm mt-0.5">{{ $product->qualityTier->warranty_text }}</p>
                        </div>
                    </div>
                @endif

                {{-- Dynamic Variant Selector --}}
                <template x-if="hasVariants && groups.length > 0">
                    <div class="space-y-4">
                        <template x-for="group in groups" :key="group.id">
                            <div>
                                <div class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2" x-text="group.name"></div>
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="val in group.values" :key="val.id">
                                        <button type="button"
                                                @click="selectValue(group.id, val.id)"
                                                :disabled="!isValueValid(group.id, val.id)"
                                                :class="selectedValues[group.id] === val.id
                                                    ? 'bg-primary text-white border-primary'
                                                    : 'bg-white text-slate-700 border-slate-300 hover:border-primary'"
                                                class="px-3.5 py-2 rounded-lg border text-xs font-semibold transition disabled:opacity-40 disabled:line-through">
                                            <span x-text="val.value"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- Qty Stepper + Add to Cart --}}
                <form method="POST" action="{{ url('/cart/items') }}" class="flex flex-wrap items-center gap-4 pt-2">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="product_variant_id" :value="activeVariant ? activeVariant.id : ''">

                    <div class="inline-flex items-center rounded-xl border border-slate-300 overflow-hidden bg-white">
                        <button type="button" @click="decrement()" class="px-3.5 py-2.5 text-slate-700 hover:bg-slate-100 font-bold">−</button>
                        <input type="number"
                               name="qty"
                               x-model.number="qty"
                               @change="clampQty()"
                               min="{{ $minQty }}"
                               @if ($maxQty) max="{{ $maxQty }}" @endif
                               step="{{ $step }}"
                               class="w-20 text-center border-0 text-sm font-semibold tabular-nums focus:ring-0">
                        <button type="button" @click="increment()" class="px-3.5 py-2.5 text-slate-700 hover:bg-slate-100 font-bold">+</button>
                    </div>

                    <button type="submit"
                            :disabled="!canPurchase"
                            class="flex-1 min-w-[200px] py-3 px-6 rounded-xl bg-primary text-white text-sm font-bold hover:opacity-90 disabled:opacity-50 disabled:cursor-not-allowed transition">
                        Add to Wholesale Cart
                    </button>
                </form>

                @if ($product->description)
                    <div class="pt-4 border-t border-slate-100 space-y-1.5">
                        <h2 class="text-sm font-semibold text-secondary">Part Specifications</h2>
                        <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line">{{ $product->description }}</p>
                    </div>
                @endif

                {{-- Compatible Devices List --}}
                @if ($product->deviceModels->isNotEmpty())
                    <div class="pt-4 border-t border-slate-100 space-y-2.5">
                        <h2 class="text-sm font-semibold text-secondary">Compatible Device Models</h2>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($product->deviceModels as $dm)
                                <a href="{{ route('models.show', [$dm->brand, $dm]) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:border-primary text-xs font-medium text-slate-700">
                                    <span>{{ $dm->brand?->name }} {{ $dm->name }}</span>
                                    @if ($dm->pivot?->part_code)
                                        <span class="font-mono text-[10px] text-slate-400">({{ $dm->pivot->part_code }})</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>
</x-storefront-layout>
