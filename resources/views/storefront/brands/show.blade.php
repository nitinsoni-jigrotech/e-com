<x-storefront-layout :title="$brand->name . ' Spare Parts'">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <nav class="text-xs text-slate-500">
            <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
            <span class="mx-1">/</span>
            <a href="{{ route('brands.index') }}" class="hover:text-primary">Brands</a>
            <span class="mx-1">/</span>
            <span class="text-slate-800 font-medium">{{ $brand->name }}</span>
        </nav>

        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-secondary">{{ $brand->name }} Models</h1>
            <p class="text-sm text-slate-600 mt-1">Select a device model to view strictly compatible replacement parts.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @forelse ($models as $model)
                <a href="{{ route('models.show', [$brand, $model]) }}" class="bg-white rounded-xl border border-slate-200 p-5 hover:border-primary hover:shadow-sm transition flex items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-secondary">{{ $model->name }}</div>
                        <div class="text-xs text-slate-500 mt-1">{{ $model->products_count }} parts available</div>
                    </div>
                    <span class="text-primary font-bold">&rarr;</span>
                </a>
            @empty
                <div class="col-span-full bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500 text-sm">
                    No active models available under {{ $brand->name }}.
                </div>
            @endforelse
        </div>
    </section>
</x-storefront-layout>
