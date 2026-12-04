<x-storefront-layout title="All Smartphone Brands">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <nav class="text-xs text-slate-500">
            <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
            <span class="mx-1">/</span>
            <span class="text-slate-800 font-medium">Brands</span>
        </nav>

        <h1 class="text-2xl sm:text-3xl font-bold text-secondary">Select Your Smartphone Brand</h1>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-5">
            @foreach ($brands as $brand)
                <a href="{{ route('brands.show', $brand) }}" class="bg-white rounded-2xl border border-slate-200 p-6 text-center hover:border-primary hover:shadow-md transition flex flex-col items-center gap-3">
                    @if ($brand->logo_path && file_exists(public_path('storage/' . $brand->logo_path)))
                        <img src="{{ asset('storage/' . $brand->logo_path) }}" alt="{{ $brand->name }}" class="h-14 w-auto object-contain">
                    @else
                        <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-primary/10 text-primary font-bold text-xl">
                            {{ strtoupper(substr($brand->name, 0, 2)) }}
                        </span>
                    @endif
                    <div>
                        <div class="font-bold text-secondary">{{ $brand->name }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">{{ $brand->device_models_count }} active models</div>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
</x-storefront-layout>
