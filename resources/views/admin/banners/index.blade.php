<x-admin-layout title="Banners" header="Homepage Banners">
    <x-slot:actions>
        <a href="{{ route('admin.banners.create') }}" class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">+ Add Banner</a>
    </x-slot:actions>

    <x-admin.table :headers="['Image', 'Title', 'Link', 'Order', 'Status', 'Actions']">
        @forelse ($banners as $banner)
            <tr>
                <td class="px-4 py-3">
                    <img src="{{ asset('storage/' . $banner->image_path) }}" alt="{{ $banner->title }}" class="h-10 w-20 rounded object-cover border border-slate-200">
                </td>
                <td class="px-4 py-3">
                    <div class="font-medium text-slate-900">{{ $banner->title }}</div>
                    <div class="text-xs text-slate-500">{{ $banner->subtitle }}</div>
                </td>
                <td class="px-4 py-3 text-xs font-mono">{{ $banner->link_url ?? '—' }}</td>
                <td class="px-4 py-3 tabular-nums">{{ $banner->sort_order }}</td>
                <td class="px-4 py-3">{{ $banner->is_active ? 'Active' : 'Inactive' }}</td>
                <td class="px-4 py-3 whitespace-nowrap space-x-2">
                    <a href="{{ route('admin.banners.edit', $banner) }}" class="text-primary hover:underline font-medium">Edit</a>
                    <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" class="inline" onsubmit="return confirm('Delete this banner?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-rose-600 hover:underline font-medium">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">No banners found.</td></tr>
        @endforelse
    </x-admin.table>

    {{ $banners->links() }}
</x-admin-layout>
