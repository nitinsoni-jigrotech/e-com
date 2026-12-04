<x-admin-layout :title="$brand->exists ? 'Edit Brand' : 'Add Brand'" :header="$brand->exists ? 'Edit Brand: ' . $brand->name : 'Add Brand'">
    <form method="POST"
          action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}"
          enctype="multipart/form-data"
          class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm max-w-2xl space-y-4">
        @csrf
        @if ($brand->exists) @method('PUT') @endif

        <x-admin.input label="Brand Name" name="name" :value="$brand->name" required />
        <x-admin.input label="Slug" name="slug" :value="$brand->slug" hint="Leave blank to auto-generate from name." />
        <x-admin.input label="Sort Order" name="sort_order" type="number" min="0" :value="$brand->sort_order" />

        <div>
            <x-admin.input label="Brand Logo (JPEG, PNG, WebP, max 2MB)" name="logo" type="file" accept="image/jpeg,image/png,image/webp" />
            @if ($brand->logo_path)
                <img src="{{ asset('storage/' . $brand->logo_path) }}" alt="{{ $brand->name }}" class="mt-2 h-14 rounded border border-slate-200 p-1">
            @endif
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $brand->is_active)) class="rounded border-slate-300 text-primary focus:ring-primary">
            Active on storefront
        </label>

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">Save Brand</button>
            <a href="{{ route('admin.brands.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">Cancel</a>
        </div>
    </form>
</x-admin-layout>
