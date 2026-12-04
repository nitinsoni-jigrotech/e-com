<x-admin-layout title="Device Models" header="Device Models">
    <x-slot:actions>
        <a href="{{ route('admin.models.create') }}" class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">+ Add Model</a>
    </x-slot:actions>

    <form method="GET" action="{{ route('admin.models.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap gap-3 items-end">
        <div class="w-48">
            <x-admin.select label="Brand" name="brand_id" :options="$brands" :selected="request('brand_id')" placeholder="All Brands" />
        </div>
        <div class="flex-1 min-w-[200px]">
            <x-admin.input label="Search Model" name="q" :value="request('q')" placeholder="e.g. iPhone 15" />
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-secondary text-white text-sm font-medium">Filter</button>
        <a href="{{ route('admin.models.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-sm text-slate-600">Reset</a>
    </form>

    <x-admin.table :headers="['Brand', 'Model Name', 'Popular', 'Parts', 'Order', 'Status', 'Actions']">
        @forelse ($models as $model)
            <tr>
                <td class="px-4 py-3 text-slate-600">{{ $model->brand?->name }}</td>
                <td class="px-4 py-3 font-medium text-slate-900">{{ $model->name }}</td>
                <td class="px-4 py-3">{{ $model->is_popular ? 'Yes' : '—' }}</td>
                <td class="px-4 py-3 tabular-nums">{{ $model->products_count }}</td>
                <td class="px-4 py-3 tabular-nums">{{ $model->sort_order }}</td>
                <td class="px-4 py-3">
                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $model->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                        {{ $model->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </td>
                <td class="px-4 py-3 whitespace-nowrap space-x-2">
                    <a href="{{ route('admin.models.edit', $model) }}" class="text-primary hover:underline font-medium">Edit</a>
                    <form method="POST" action="{{ route('admin.models.destroy', $model) }}" class="inline" onsubmit="return confirm('Delete this model?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-600 hover:underline font-medium">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">No models found.</td></tr>
        @endforelse
    </x-admin.table>

    {{ $models->links() }}
</x-admin-layout>
