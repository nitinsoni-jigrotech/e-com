<x-admin-layout title="CMS Pages" header="CMS Pages">
    <x-slot:actions>
        <a href="{{ route('admin.pages.create') }}" class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">+ Add Page</a>
    </x-slot:actions>

    <x-admin.table :headers="['Title', 'Slug', 'Status', 'Updated', 'Actions']">
        @forelse ($pages as $page)
            <tr>
                <td class="px-4 py-3 font-medium text-slate-900">{{ $page->title }}</td>
                <td class="px-4 py-3 font-mono text-xs text-slate-500">/pages/{{ $page->slug }}</td>
                <td class="px-4 py-3">{{ $page->is_published ? 'Published' : 'Draft' }}</td>
                <td class="px-4 py-3 text-xs text-slate-500">{{ $page->updated_at?->format('d M Y') }}</td>
                <td class="px-4 py-3 whitespace-nowrap space-x-2">
                    <a href="{{ route('admin.pages.edit', $page) }}" class="text-primary hover:underline font-medium">Edit</a>
                    <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" class="inline" onsubmit="return confirm('Delete this page?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-rose-600 hover:underline font-medium">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No pages found.</td></tr>
        @endforelse
    </x-admin.table>

    {{ $pages->links() }}
</x-admin-layout>
