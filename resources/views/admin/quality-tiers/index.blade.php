<x-admin-layout title="Quality Tiers" header="Quality Tiers">
    <x-slot:actions>
        <a href="{{ route('admin.quality-tiers.create') }}" class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">+ Add Quality Tier</a>
    </x-slot:actions>

    <x-admin.table :headers="['Name', 'Badge', 'Warranty Text', 'Products', 'Status', 'Actions']">
        @forelse ($tiers as $tier)
            <tr>
                <td class="px-4 py-3 font-medium text-slate-900">{{ $tier->name }}</td>
                <td class="px-4 py-3">
                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold text-white" style="background-color: {{ $tier->badge_color }}">
                        {{ $tier->badge_label }}
                    </span>
                </td>
                <td class="px-4 py-3 max-w-md text-slate-600">{{ $tier->warranty_text }}</td>
                <td class="px-4 py-3 tabular-nums">{{ $tier->products_count }}</td>
                <td class="px-4 py-3">{{ $tier->is_active ? 'Active' : 'Inactive' }}</td>
                <td class="px-4 py-3 whitespace-nowrap space-x-2">
                    <a href="{{ route('admin.quality-tiers.edit', $tier) }}" class="text-primary hover:underline font-medium">Edit</a>
                    <form method="POST" action="{{ route('admin.quality-tiers.destroy', $tier) }}" class="inline" onsubmit="return confirm('Delete this quality tier?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-600 hover:underline font-medium">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">No quality tiers found.</td></tr>
        @endforelse
    </x-admin.table>
</x-admin-layout>
