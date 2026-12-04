<x-admin-layout title="Brands" header="Brands">
    <x-slot:actions>
        <a href="{{ route('admin.brands.create') }}" class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">+ Add Brand</a>
    </x-slot:actions>

    <x-admin.table :headers="['Logo', 'Name', 'Slug', 'Models', 'Order', 'Status', 'Actions']">
        @forelse ($brands as $brand)
            <tr>
                <td class="px-4 py-3">
                    @if ($brand->logo_path)
                        <img src="{{ asset('storage/' . $brand->logo_path) }}" alt="{{ $brand->name }}" class="h-9 w-9 rounded object-contain border border-slate-200 bg-white">
                    @else
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded bg-slate-100 text-xs font-bold text-slate-500">{{ substr($brand->name, 0, 2) }}</span>
                    @endif
                </td>
                <td class="px-4 py-3 font-medium text-slate-900">{{ $brand->name }}</td>
                <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $brand->slug }}</td>
                <td class="px-4 py-3 tabular-nums">{{ $brand->device_models_count }}</td>
                <td class="px-4 py-3 tabular-nums">{{ $brand->sort_order }}</td>
                <td class="px-4 py-3">
                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $brand->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                        {{ $brand->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </td>
                <td class="px-4 py-3 whitespace-nowrap space-x-2">
                    <a href="{{ route('admin.brands.edit', $brand) }}" class="text-primary hover:underline font-medium">Edit</a>
                    <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" class="inline" onsubmit="return confirm('Delete this brand?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-600 hover:underline font-medium">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">No brands found.</td></tr>
        @endforelse
    </x-admin.table>

    {{ $brands->links() }}
</x-admin-layout>
