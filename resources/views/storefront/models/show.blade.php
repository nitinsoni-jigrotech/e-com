<x-storefront-layout :title="$brand->name . ' ' . $model->name . ' Parts'">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <nav class="text-xs text-slate-500 flex flex-wrap items-center gap-1.5">
            <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
            <span>&gt;</span>
            <a href="{{ route('brands.show', $brand) }}" class="hover:text-primary">{{ $brand->name }}</a>
            <span>&gt;</span>
            <span class="text-slate-800 font-semibold">{{ $model->name }}</span>
        </nav>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-primary">{{ $brand->name }}</div>
                <h1 class="text-2xl sm:text-3xl font-bold text-secondary">{{ $model->name }} Wholesale Parts</h1>
            </div>
            <div class="text-sm text-slate-600 tabular-nums">{{ $products->total() }} compatible parts</div>
        </div>

        {{-- Category Chips --}}
        <div class="space-y-2">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Category</div>
            <div class="flex gap-2 overflow-x-auto pb-1">
                <a href="{{ route('models.show', [$brand, $model, 'tier' => $tierSlug ?: null]) }}"
                   class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-semibold border transition {{ $categorySlug === '' ? 'bg-primary text-white border-primary' : 'bg-white text-slate-700 border-slate-200 hover:border-primary' }}">
                    All Categories
                </a>
                @foreach ($flatCategories as $cat)
                    <a href="{{ route('models.show', [$brand, $model, 'category' => $cat->slug, 'tier' => $tierSlug ?: null]) }}"
                       class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-semibold border transition {{ $categorySlug === $cat->slug ? 'bg-primary text-white border-primary' : 'bg-white text-slate-700 border-slate-200 hover:border-primary' }}">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Quality Tier Filter Chips --}}
        <div class="space-y-2">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Quality Grade</div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('models.show', [$brand, $model, 'category' => $categorySlug ?: null]) }}"
                   class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition {{ $tierSlug === '' ? 'bg-secondary text-white border-secondary' : 'bg-white text-slate-700 border-slate-200 hover:border-secondary' }}">
                    All Grades
                </a>
                @foreach ($qualityTiers as $tier)
                    <a href="{{ route('models.show', [$brand, $model, 'category' => $categorySlug ?: null, 'tier' => $tier->slug]) }}"
                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition {{ $tierSlug === $tier->slug ? 'bg-secondary text-white border-secondary' : 'bg-white text-slate-700 border-slate-200 hover:border-secondary' }}">
                        {{ $tier->badge_label }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Product Grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @forelse ($products as $product)
                <x-storefront.product-card :product="$product" />
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-2">
                    <p class="font-semibold text-slate-700">No parts match the selected filters for {{ $model->name }}.</p>
                    <a href="{{ route('models.show', [$brand, $model]) }}" class="inline-block text-sm font-medium text-primary hover:underline">Clear filters</a>
                </div>
            @endforelse
        </div>

        {{ $products->links() }}
    </section>
</x-storefront-layout>
