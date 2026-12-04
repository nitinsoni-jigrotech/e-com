<x-admin-layout title="Categories" header="Nested Categories">
    <x-slot:actions>
        <a href="{{ route('admin.categories.create') }}" class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">+ Add Root Category</a>
    </x-slot:actions>

    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 shadow-sm space-y-2">
        @forelse ($tree as $node)
            @include('admin.categories._tree_node', ['node' => $node, 'depth' => 0])
        @empty
            <p class="text-sm text-slate-500 text-center py-6">No categories created yet.</p>
        @endforelse
    </div>
</x-admin-layout>
