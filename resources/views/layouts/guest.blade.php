<x-storefront-layout :title="$title">
    <section class="max-w-lg mx-auto px-4 sm:px-6 py-10 sm:py-14">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            {{ $slot }}
        </div>
    </section>
</x-storefront-layout>
