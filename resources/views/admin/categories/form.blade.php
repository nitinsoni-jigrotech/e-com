<x-admin-layout :title="$category->exists ? 'Edit Category' : 'Add Category'" :header="$category->exists ? 'Edit Category: ' . $category->name : 'Add Category'">
    <form method="POST"
          action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
          class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm max-w-2xl space-y-4">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <x-admin.select label="Parent Category" name="parent_id" :options="$parentOptions" :selected="$category->parent_id" placeholder="None (Root Category)" />
        <x-admin.input label="Category Name" name="name" :value="$category->name" required />
        <x-admin.input label="Slug" name="slug" :value="$category->slug" hint="Leave blank to auto-generate." />
        <x-admin.input label="Sort Order" name="sort_order" type="number" min="0" :value="$category->sort_order" />

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active)) class="rounded border-slate-300 text-primary focus:ring-primary">
            Active
        </label>

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">Save Category</button>
            <a href="{{ route('admin.categories.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">Cancel</a>
        </div>
    </form>
</x-admin-layout>
