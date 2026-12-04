<x-storefront-layout title="Wholesale Smartphone Parts & Repair Supplies">
    {{-- Hero Section (Device-First Search & Selector) --}}
    <section class="bg-gradient-to-br from-secondary via-secondary to-primary text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-12 sm:py-16 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-7 space-y-5">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-accent text-xs font-semibold uppercase tracking-wider">
                    B2B Wholesale Smartphone Spare Parts
                </span>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">
                    Find Exact OEM &amp; OLED Parts by Device Model
                </h1>
                <p class="text-slate-200 text-sm sm:text-base max-w-2xl">
                    Pre-tested displays, zero-cycle batteries, charging sub-boards, and bulk repair accessories with strict device compatibility and tier warranties.
                </p>

                {{-- Live Device Search Autocomplete --}}
                <div x-data="{
                        query: '',
                        results: [],
                        open: false,
                        loading: false,
                        timer: null,
                        fetchSuggestions() {
                            clearTimeout(this.timer);
                            const q = this.query.trim();
                            if (q.length < 1) { this.results = []; this.open = false; return; }
                            this.loading = true;
                            this.timer = setTimeout(async () => {
                                try {
                                    const res = await fetch('{{ route('api.device-search') }}?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
                                    const json = await res.json();
                                    this.results = json.data || [];
                                    this.open = true;
                                } catch (e) {
                                    this.results = [];
                                } finally {
                                    this.loading = false;
                                }
                            }, 220);
                        }
                    }"
                     @click.outside="open = false"
                     class="relative max-w-xl">
                    <form action="{{ route('search') }}" method="GET" class="flex shadow-lg rounded-xl overflow-hidden bg-white">
                        <input
                            type="search"
                            name="q"
                            x-model="query"
                            @input="fetchSuggestions()"
                            @focus="if (results.length) open = true"
                            placeholder="Type device model (e.g. iPhone 13, Galaxy S23) or part code..."
                            class="w-full border-0 text-slate-900 px-4 py-3.5 text-sm focus:ring-0"
                            autocomplete="off"
                        >
                        <button type="submit" class="px-5 sm:px-6 bg-accent text-secondary font-bold text-sm hover:opacity-95 transition shrink-0">
                            Search
                        </button>
                    </form>

                    <div x-show="open" x-cloak class="absolute left-0 right-0 mt-1.5 bg-white text-slate-900 rounded-xl shadow-xl border border-slate-200 overflow-hidden z-20">
                        <template x-if="loading">
                            <div class="px-4 py-3 text-xs text-slate-500">Searching models...</div>
                        </template>
                        <template x-if="!loading && results.length === 0">
                            <div class="px-4 py-3 text-xs text-slate-500">No matching device models. Press Search to search parts.</div>
                        </template>
                        <template x-for="item in results" :key="item.id">
                            <a :href="item.url" class="flex items-center justify-between px-4 py-2.5 text-sm hover:bg-slate-50 border-b border-slate-100 last:border-0">
                                <span class="font-medium text-secondary" x-text="item.name"></span>
                                <span class="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-600" x-text="item.brand"></span>
                            </a>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Chained Brand -> Model Selector --}}
            <div class="lg:col-span-5">
                <div x-data="{
                        brandsMap: @js($brandModelsMap),
                        selectedBrand: '',
                        selectedModelUrl: '',
                        get models() {
                            return this.selectedBrand && this.brandsMap[this.selectedBrand]
                                ? this.brandsMap[this.selectedBrand].models
                                : [];
                        },
                        go() {
                            if (this.selectedModelUrl) {
                                window.location.href = this.selectedModelUrl;
                            }
                        }
                    }"
                     class="bg-white text-slate-900 rounded-2xl p-6 shadow-xl border border-white/20 space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-secondary">Quick Device Selector</h2>
                        <p class="text-xs text-slate-500">Select brand and model to browse exact compatible spares</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">1. Select Brand</label>
                        <select x-model="selectedBrand" @change="selectedModelUrl = ''" class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                            <option value="">Choose Brand...</option>
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->slug }}">{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">2. Select Device Model</label>
                        <select x-model="selectedModelUrl" :disabled="!selectedBrand" class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary disabled:bg-slate-100">
                            <option value="">Choose Model...</option>
                            <template x-for="m in models" :key="m.slug">
                                <option :value="m.url" x-text="m.name"></option>
                            </template>
                        </select>
                    </div>

                    <button type="button"
                            @click="go()"
                            :disabled="!selectedModelUrl"
                            class="w-full py-3 rounded-lg bg-primary text-white text-sm font-semibold hover:opacity-90 disabled:opacity-50 transition">
                        Find Compatible Parts &rarr;
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- Brands Grid --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-xl font-bold text-secondary">Browse by Brand</h2>
            <a href="{{ route('brands.index') }}" class="text-sm font-semibold text-primary hover:underline">All Brands &rarr;</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @foreach ($brands as $brand)
                <a href="{{ route('brands.show', $brand) }}" class="bg-white rounded-2xl border border-slate-200 p-5 text-center hover:border-primary hover:shadow-md transition flex flex-col items-center gap-2.5">
                    @if ($brand->logo_path && file_exists(public_path('storage/' . $brand->logo_path)))
                        <img src="{{ asset('storage/' . $brand->logo_path) }}" alt="{{ $brand->name }}" class="h-12 w-auto object-contain">
                    @else
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 text-primary font-bold text-lg">
                            {{ strtoupper(substr($brand->name, 0, 2)) }}
                        </span>
                    @endif
                    <div>
                        <div class="font-semibold text-sm text-secondary">{{ $brand->name }}</div>
                        <div class="text-xs text-slate-500">{{ $brand->device_models_count }} models</div>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Popular Models --}}
    @if ($popularModels->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 pb-10">
            <h2 class="text-xl font-bold text-secondary mb-5">Popular Repair Models</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                @foreach ($popularModels as $model)
                    <a href="{{ route('models.show', [$model->brand, $model]) }}"
                       class="bg-white rounded-xl border border-slate-200 p-4 hover:border-primary hover:shadow-sm transition flex flex-col justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-primary">{{ $model->brand?->name }}</div>
                            <div class="font-bold text-sm text-secondary mt-0.5">{{ $model->name }}</div>
                        </div>
                        <div class="text-xs text-slate-500">{{ $model->products_count }} compatible parts &rarr;</div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Banners / Offers --}}
    @if ($banners->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 pb-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach ($banners as $banner)
                    <div class="relative rounded-2xl overflow-hidden border border-slate-200 bg-secondary text-white p-6 sm:p-8 flex flex-col justify-between min-h-[170px]">
                        @if ($banner->image_path && file_exists(public_path('storage/' . $banner->image_path)))
                            <img src="{{ asset('storage/' . $banner->image_path) }}" alt="{{ $banner->title }}" class="absolute inset-0 h-full w-full object-cover opacity-25">
                        @endif
                        <div class="relative z-10 space-y-2 max-w-md">
                            <h3 class="text-lg sm:text-xl font-bold">{{ $banner->title }}</h3>
                            @if ($banner->subtitle)
                                <p class="text-xs sm:text-sm text-slate-200">{{ $banner->subtitle }}</p>
                            @endif
                        </div>
                        @if ($banner->link_url)
                            <div class="relative z-10 pt-4">
                                <a href="{{ $banner->link_url }}" class="inline-flex px-4 py-2 rounded-lg bg-accent text-secondary text-xs font-bold hover:opacity-95">
                                    {{ $banner->cta_text ?: 'Explore Offer' }} &rarr;
                                </a>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Quality Tiers Trust Strip --}}
    @if ($qualityTiers->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 pb-12">
            <h2 class="text-xl font-bold text-secondary mb-5">Part Quality Grades &amp; Warranty</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach ($qualityTiers as $tier)
                    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-2">
                        <x-storefront.tier-badge :tier="$tier" />
                        <p class="text-sm text-slate-600 leading-relaxed">{{ $tier->warranty_text }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</x-storefront-layout>
