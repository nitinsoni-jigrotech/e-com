<x-admin-layout :title="$page->exists ? 'Edit Page' : 'Add Page'" :header="$page->exists ? 'Edit Page: ' . $page->title : 'Add CMS Page'">
    <form method="POST"
          action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}"
          class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm max-w-3xl space-y-4">
        @csrf
        @if ($page->exists) @method('PUT') @endif

        <x-admin.input label="Page Title" name="title" :value="$page->title" required />
        <x-admin.input label="Slug" name="slug" :value="$page->slug" hint="Auto-generated if blank." />
        <x-admin.textarea label="HTML Content (Sanitized on save)" name="content" rows="10" :value="$page->content" required />
        <x-admin.input label="Meta Title" name="meta_title" :value="$page->meta_title" />
        <x-admin.textarea label="Meta Description" name="meta_description" rows="2" :value="$page->meta_description" />

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $page->is_published)) class="rounded border-slate-300 text-primary focus:ring-primary">
            Published
        </label>

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">Save Page</button>
            <a href="{{ route('admin.pages.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</a>
        </div>
    </form>
</x-admin-layout>
