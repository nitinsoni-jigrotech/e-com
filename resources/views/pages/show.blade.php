<x-storefront-layout :title="$page->meta_title ?: $page->title" :meta-description="$page->meta_description">
    <section class="max-w-4xl mx-auto px-4 sm:px-6 py-10">
        <nav class="text-xs text-slate-500 mb-4">
            <a href="{{ url('/') }}" class="hover:text-primary">Home</a>
            <span class="mx-1">/</span>
            <span class="text-slate-800 font-medium">{{ $page->title }}</span>
        </nav>

        <article class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-10 shadow-sm">
            <h1 class="text-2xl sm:text-3xl font-bold text-secondary mb-6">{{ $page->title }}</h1>
            <div class="prose prose-slate max-w-none text-slate-700 leading-relaxed space-y-4">
                {!! $safeContent !!}
            </div>
        </article>
    </section>
</x-storefront-layout>
