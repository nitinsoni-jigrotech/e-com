<x-admin-layout :title="$model->exists ? 'Edit Model' : 'Add Model'" :header="$model->exists ? 'Edit Model: ' . $model->name : 'Add Device Model'">
    <form method="POST"
          action="{{ $model->exists ? route('admin.models.update', $model) : route('admin.models.store') }}"
          enctype="multipart/form-data"
          class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm max-w-2xl space-y-4">
        @csrf
        @if ($model->exists) @method('PUT') @endif

        <x-admin.select label="Brand" name="brand_id" :options="$brands" :selected="$model->brand_id" placeholder="Select Brand" required />
        <x-admin.input label="Model Name" name="name" :value="$model->name" required />
        <x-admin.input label="Slug" name="slug" :value="$model->slug" hint="Leave blank to auto-generate." />
        <x-admin.input label="Sort Order" name="sort_order" type="number" min="0" :value="$model->sort_order" />

        <div>
            <x-admin.input label="Model Image (JPEG, PNG, WebP, max 2MB)" name="image" type="file" accept="image/jpeg,image/png,image/webp" />
            @if ($model->image_path)
                <img src="{{ asset('storage/' . $model->image_path) }}" alt="{{ $model->name }}" class="mt-2 h-16 rounded border border-slate-200 p-1">
            @endif
        </div>

        <div class="flex flex-wrap gap-6">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_popular" value="1" @checked(old('is_popular', $model->is_popular)) class="rounded border-slate-300 text-primary focus:ring-primary">
                Show in Popular Models
            </label>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $model->is_active)) class="rounded border-slate-300 text-primary focus:ring-primary">
                Active
            </label>
        </div>

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">Save Model</button>
            <a href="{{ route('admin.models.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">Cancel</a>
        </div>
    </form>
</x-admin-layout>
