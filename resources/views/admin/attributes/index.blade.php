<x-admin-layout title="Attributes" header="Variant Attributes & Values">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <form method="POST" action="{{ route('admin.attributes.store') }}" class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
            @csrf
            <h2 class="text-base font-semibold text-slate-900">New Attribute</h2>
            <x-admin.input label="Attribute Name" name="name" placeholder="e.g. Colour, Version" required />
            <x-admin.input label="Slug" name="slug" placeholder="Optional" />
            <x-admin.input label="Sort Order" name="sort_order" type="number" min="0" value="0" />
            <button type="submit" class="w-full py-2.5 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">Create Attribute</button>
        </form>

        <div class="lg:col-span-2 space-y-4">
            @forelse ($attributes as $attribute)
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900">{{ $attribute->name }}</h3>
                            <p class="text-xs font-mono text-slate-400">{{ $attribute->slug }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.attributes.destroy', $attribute) }}" onsubmit="return confirm('Delete this attribute?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Delete Attribute</button>
                        </form>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @forelse ($attribute->values as $val)
                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-sm">
                                <span class="font-medium text-slate-800">{{ $val->value }}</span>
                                <span class="text-xs text-slate-400">({{ $val->variants_count }})</span>
                                <form method="POST" action="{{ route('admin.attributes.values.destroy', $val) }}" onsubmit="return confirm('Delete value?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-500 hover:text-rose-700 text-xs font-bold">&times;</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">No values added yet.</p>
                        @endforelse
                    </div>

                    <form method="POST" action="{{ route('admin.attributes.values.store', $attribute) }}" class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
                        @csrf
                        <input type="text" name="value" required placeholder="Add value (e.g. Matte Black)" class="flex-1 min-w-[180px] rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                        <input type="number" name="sort_order" value="0" min="0" class="w-24 rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary" title="Sort Order">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-secondary text-white text-sm font-medium">+ Add Value</button>
                    </form>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-slate-200 p-6 text-center text-slate-500 text-sm">No attributes created yet.</div>
            @endforelse
        </div>
    </div>
</x-admin-layout>
