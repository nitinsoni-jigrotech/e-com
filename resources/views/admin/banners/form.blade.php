<x-admin-layout :title="$banner->exists ? 'Edit Banner' : 'Add Banner'" :header="$banner->exists ? 'Edit Banner' : 'Add Banner'">
    <form method="POST"
          action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}"
          enctype="multipart/form-data"
          class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm max-w-2xl space-y-4">
        @csrf
        @if ($banner->exists) @method('PUT') @endif

        <x-admin.input label="Title" name="title" :value="$banner->title" required />
        <x-admin.input label="Subtitle" name="subtitle" :value="$banner->subtitle" />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-admin.input label="Link URL" name="link_url" :value="$banner->link_url" placeholder="/brands" />
            <x-admin.input label="CTA Text" name="cta_text" :value="$banner->cta_text" placeholder="Browse Parts" />
        </div>
        <div>
            <x-admin.input label="Banner Image (JPEG, PNG, WebP, max 2MB)" name="image" type="file" accept="image/jpeg,image/png,image/webp" :required="! $banner->exists" />
            @if ($banner->image_path)
                <img src="{{ asset('storage/' . $banner->image_path) }}" alt="{{ $banner->title }}" class="mt-2 h-24 rounded border border-slate-200">
            @endif
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-admin.input label="Sort Order" name="sort_order" type="number" min="0" :value="$banner->sort_order" />
            <x-admin.input label="Starts At" name="starts_at" type="datetime-local" :value="$banner->starts_at?->format('Y-m-d\TH:i')" />
            <x-admin.input label="Ends At" name="ends_at" type="datetime-local" :value="$banner->ends_at?->format('Y-m-d\TH:i')" />
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active)) class="rounded border-slate-300 text-primary focus:ring-primary">
            Active
        </label>

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">Save Banner</button>
            <a href="{{ route('admin.banners.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</a>
        </div>
    </form>
</x-admin-layout>
