<div x-data="{ open: true }" class="border border-slate-200 rounded-lg bg-white">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 bg-slate-50/70 rounded-lg">
        <div class="flex items-center gap-2 min-w-0">
            @if ($node->children->isNotEmpty())
                <button type="button" @click="open = !open" class="text-xs font-mono px-1.5 py-0.5 rounded bg-slate-200 text-slate-700">
                    <span x-text="open ? '−' : '+'">−</span>
                </button>
            @else
                <span class="text-xs text-slate-400 px-1.5">&bull;</span>
            @endif
            <span class="font-medium text-slate-900 text-sm">{{ $node->name }}</span>
            <span class="text-xs font-mono text-slate-400">/{{ $node->slug }}</span>
            <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 tabular-nums">{{ $node->products_count }} parts</span>
            @unless ($node->is_active)
                <span class="text-xs px-2 py-0.5 rounded-full bg-rose-100 text-rose-700">Inactive</span>
            @endunless
        </div>
        <div class="flex items-center gap-3 text-xs font-medium">
            <a href="{{ route('admin.categories.create', ['parent_id' => $node->id]) }}" class="text-emerald-700 hover:underline">+ Subcategory</a>
            <a href="{{ route('admin.categories.edit', $node) }}" class="text-primary hover:underline">Edit</a>
            <form method="POST" action="{{ route('admin.categories.destroy', $node) }}" class="inline" onsubmit="return confirm('Delete this category?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-rose-600 hover:underline">Delete</button>
            </form>
        </div>
    </div>

    @if ($node->children->isNotEmpty())
        <div x-show="open" class="pl-6 pr-3 py-2 space-y-2 border-t border-slate-100">
            @foreach ($node->children as $child)
                @include('admin.categories._tree_node', ['node' => $child, 'depth' => $depth + 1])
            @endforeach
        </div>
    @endif
</div>
