<x-storefront-layout :title="$query !== '' ? 'Search: ' . $query : 'Search Parts'">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4">
            <h1 class="text-xl sm:text-2xl font-bold text-secondary">
                @if ($query !== '')
                    Search results for &ldquo;{{ $query }}&rdquo;
                @else
                    Browse Wholesale Spare Parts
                @endif
            </h1>

            <form action="{{ route('search') }}" method="GET" class="flex flex-wrap gap-3">
                <input type="search" name="q" value="{{ $query }}" placeholder="Search part name, device model, or part code..." class="flex-1 min-w-[220px] rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                @if ($tierSlug !== '')
                    <input type="hidden" name="tier" value="{{ $tierSlug }}">
                @endif
                <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary text-white text-sm font-semibold hover:opacity-90">Search</button>
            </form>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('search', ['q' => $query ?: null]) }}"
                   class="px-3 py-1 rounded-full text-xs font-semibold border {{ $tierSlug === '' ? 'bg-secondary text-white border-secondary' : 'bg-white text-slate-700 border-slate-200' }}">
                    All Grades
                </a>
                @foreach ($qualityTiers as $tier)
                    <a href="{{ route('search', ['q' => $query ?: null, 'tier' => $tier->slug]) }}"
                       class="px-3 py-1 rounded-full text-xs font-semibold border {{ $tierSlug === $tier->slug ? 'bg-secondary text-white border-secondary' : 'bg-white text-slate-700 border-slate-200' }}">
                        {{ $tier->badge_label }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($matchingModels->isNotEmpty())
            <div class="space-y-3">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Matching Device Models</h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach ($matchingModels as $dm)
                        <a href="{{ route('models.show', [$dm->brand, $dm]) }}" class="bg-white rounded-xl border border-slate-200 p-3.5 hover:border-primary transition">
                            <div class="text-[11px] font-semibold text-primary">{{ $dm->brand?->name }}</div>
                            <div class="font-bold text-sm text-secondary">{{ $dm->name }}</div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Matching Parts ({{ $products->total() }})</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @forelse ($products as $product)
                    <x-storefront.product-card :product="$product" />
                @empty
                    <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-500 text-sm">
                        No parts found matching your search. Try another model name or part code.
                    </div>
                @endforelse
            </div>

            {{ $products->links() }}
        </div>
    </section>
</x-storefront-layout>
