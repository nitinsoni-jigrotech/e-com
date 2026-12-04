<x-admin-layout :title="$tier->exists ? 'Edit Quality Tier' : 'Add Quality Tier'" :header="$tier->exists ? 'Edit Quality Tier: ' . $tier->name : 'Add Quality Tier'">
    <form method="POST"
          action="{{ $tier->exists ? route('admin.quality-tiers.update', $tier) : route('admin.quality-tiers.store') }}"
          class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm max-w-2xl space-y-4">
        @csrf
        @if ($tier->exists) @method('PUT') @endif

        <x-admin.input label="Tier Name" name="name" :value="$tier->name" required />
        <x-admin.input label="Slug" name="slug" :value="$tier->slug" hint="Leave blank to auto-generate." />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-admin.input label="Badge Label" name="badge_label" :value="$tier->badge_label" required />
            <x-admin.input label="Badge Hex Color" name="badge_color" type="color" :value="$tier->badge_color" class="h-10 p-1" required />
        </div>
        <x-admin.textarea label="Warranty Text" name="warranty_text" rows="3" :value="$tier->warranty_text" required />
        <x-admin.input label="Sort Order" name="sort_order" type="number" min="0" :value="$tier->sort_order" />

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $tier->is_active)) class="rounded border-slate-300 text-primary focus:ring-primary">
            Active
        </label>

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">Save Tier</button>
            <a href="{{ route('admin.quality-tiers.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">Cancel</a>
        </div>
    </form>
</x-admin-layout>
